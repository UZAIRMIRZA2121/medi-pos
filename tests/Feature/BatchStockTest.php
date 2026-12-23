<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckActiveSubscription;
use App\Models\Category;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Old stock sells first at its own price and expiry; the next batch takes over when it is finished. */
class BatchStockTest extends TestCase
{
    use RefreshDatabase;

    private Medicine $med;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $user->forceFill(['type' => 'store'])->save();
        $this->withoutMiddleware(CheckActiveSubscription::class);
        $this->actingAs($user);
        Shift::create(['user_id' => $user->id, 'opened_at' => now(), 'opening_balance' => 0, 'status' => 'open']);
        $cat = Category::create(['user_id' => $user->id, 'name' => 'Syrups']);
        $this->supplier = Supplier::create(['user_id' => $user->id, 'name' => 'Demo Supplier', 'phone' => '0300']);
        // 5 old bottles: cost 150, retail 200, expiry June 2027.
        $this->med = Medicine::create([
            'user_id' => $user->id, 'category_id' => $cat->id, 'name' => 'Demo Syrup', 'batch_number' => 'OLD',
            'purchase_price' => 150, 'sale_price' => 200, 'pack_purchase_price' => 150, 'pack_sale_price' => 200,
            'stock_quantity' => 5, 'pack_stock_quantity' => 5, 'items_per_pack' => 1, 'low_stock_level' => 1, 'expiry_date' => '2027-06-30',
        ]);
    }

    private function buy(int $qty = 10, float $sale = 240, float $cost = 180, string $expiry = '2028-12-31', string $batch = 'NEW')
    {
        return $this->postJson('/purchase-orders', ['supplier_id' => $this->supplier->id, 'items' => [[
            'id' => $this->med->id, 'qty' => $qty, 'purchase_price' => $cost, 'sale_price' => $sale, 'expiry_date' => $expiry, 'batch' => $batch,
        ]]])->assertOk()->assertJson(['success' => true]);
    }

    /** @param array $lines [[qty, price], ...] */
    private function sell(array $lines, array $extra = [])
    {
        return $this->postJson('/pos/checkout', $extra + ['paid_amount' => 0, 'items' => array_map(fn ($l) => [
            'medicine_id' => $this->med->id, 'quantity' => $l[0], 'unit_price' => $l[1],
        ] + (isset($l[2]) ? ['auto_price' => $l[2]] : []), $lines)]);
    }

    private function assertMed(int $stock, float $sale, string $expiry, ?float $cost = null): void
    {
        $m = $this->med->fresh();
        $this->assertSame([$stock, $sale, $expiry], [(int) $m->stock_quantity, (float) $m->sale_price, substr((string) $m->expiry_date, 0, 10)]);
        if ($cost !== null) {
            $this->assertSame($cost, (float) $m->purchase_price);
        }
    }

    public function test_old_stock_keeps_its_price_and_expiry_until_it_is_finished(): void
    {
        $this->buy();
        $this->assertMed(15, 200, '2027-06-30', 150);
        $this->sell([[4, 200]])->assertOk();
        $this->assertMed(11, 200, '2027-06-30', 150);
        $this->sell([[1, 200]])->assertOk();
        $this->assertMed(10, 240, '2028-12-31', 180);
        $this->assertSame('NEW', $this->med->fresh()->batch_number);
    }

    private function lots(): array
    {
        $row = collect($this->getJson('/api/medicines')->assertOk()->json())->firstWhere('id', $this->med->id);

        return array_map(fn ($l) => [$l['qty'], (float) $l['sale'], substr((string) $l['expiry'], 0, 10)], $row['lots'] ?? []);
    }

    private function assertBatchesMatchStock(): void
    {
        $open = MedicineBatch::where('medicine_id', $this->med->id)->where('status', '!=', 'exhausted')->where('quantity', '>', 0)->get();
        $med = $this->med->fresh();
        $this->assertSame((int) $med->stock_quantity, (int) $open->sum('quantity'));
        $this->assertSame($open->isEmpty() ? 0 : 1, $open->where('status', 'active')->count());
        if ($active = $open->firstWhere('status', 'active')) {
            $this->assertSame([(float) $active->sale_price, $active->expiry_date], [(float) $med->sale_price, $med->expiry_date]);
        }
        $this->assertSame(0, MedicineBatch::where('quantity', '<', 0)->count());
    }

    private function form(array $changes): array
    {
        return $changes + $this->med->fresh()->only(['category_id', 'name', 'batch_number', 'purchase_price', 'sale_price', 'pack_purchase_price',
            'pack_sale_price', 'stock_quantity', 'pack_stock_quantity', 'items_per_pack', 'low_stock_level', 'expiry_date']);
    }

    public function test_one_sale_across_two_batches_bills_each_at_its_own_price_and_cost(): void
    {
        $this->buy();
        $this->assertSame([[5, 200.0, '2027-06-30'], [10, 240.0, '2028-12-31']], $this->lots());

        $r = $this->sell([[5, 200, true], [2, 240, true]])->assertOk()->json();
        $this->assertEquals(1480, $r['grand']);
        $sale = Sale::first();
        $this->assertEquals(1480 - (5 * 150 + 2 * 180), $sale->profit);
        $this->assertEquals([[5, 200, 150], [2, 240, 180]], $sale->items->map(fn ($i) => [$i->quantity, $i->unit_price, $i->purchase_price])->all());
        $this->assertMed(8, 240, '2028-12-31', 180);
        $this->assertBatchesMatchStock();
    }

    public function test_an_outdated_cart_price_is_refused_but_a_typed_price_is_allowed(): void
    {
        $this->buy();
        $this->sell([[7, 200, true]])->assertStatus(422);
        $this->assertMed(15, 200, '2027-06-30');
        $this->sell([[7, 190]])->assertOk();
        $this->assertMed(8, 240, '2028-12-31');
    }

    public function test_refund_goes_back_to_the_batch_it_was_sold_from(): void
    {
        $this->buy();
        $this->sell([[5, 200, true], [2, 240, true]])->assertOk();
        $sale = Sale::first();
        [$old, $new] = $sale->items->all();

        // One old bottle comes back: it sells first again, at 200.
        $this->postJson("/api/sales/{$sale->invoice_number}/refund", ['type' => 'partial', 'items' => [['item_id' => $old->id, 'medicine_id' => $this->med->id, 'refund_qty' => 1]]])
            ->assertJson(['success' => true]);
        $this->assertMed(9, 200, '2027-06-30', 150);
        $this->assertSame([[1, 200.0, '2027-06-30'], [8, 240.0, '2028-12-31']], $this->lots());

        // A new one comes back: the old one stays in front.
        $this->postJson("/api/sales/{$sale->invoice_number}/refund", ['type' => 'partial', 'items' => [['item_id' => $new->id, 'medicine_id' => $this->med->id, 'refund_qty' => 1]]])
            ->assertJson(['success' => true]);
        $this->assertSame([[1, 200.0, '2027-06-30'], [9, 240.0, '2028-12-31']], $this->lots());

        $this->postJson("/api/sales/{$sale->invoice_number}/refund", ['type' => 'full'])->assertJson(['success' => true]);
        $this->assertSame([[5, 200.0, '2027-06-30'], [10, 240.0, '2028-12-31']], $this->lots());
        $this->assertBatchesMatchStock();
    }

    public function test_editing_an_invoice_returns_the_old_lines_first(): void
    {
        $this->buy();
        $this->sell([[5, 200, true], [2, 240, true]])->assertOk();
        $this->sell([[3, 200]], ['invoice_id' => Sale::first()->invoice_number])->assertOk();
        $this->assertSame([[2, 200.0, '2027-06-30'], [10, 240.0, '2028-12-31']], $this->lots());
        $this->assertBatchesMatchStock();
    }

    public function test_new_stock_applies_at_once_when_nothing_old_is_left(): void
    {
        $this->sell([[5, 200]])->assertOk();
        $this->buy();
        $this->assertMed(10, 240, '2028-12-31', 180);
    }

    public function test_three_batches_follow_one_another_by_expiry(): void
    {
        $this->buy(4, 260, 190, '2029-12-31', 'C');
        $this->buy(3, 240, 180, '2028-12-31', 'B');
        $this->assertSame([200.0, 240.0, 260.0], array_column($this->lots(), 1));
        $this->sell([[5, 200, true]])->assertOk();
        $this->assertMed(7, 240, '2028-12-31');
        $this->sell([[3, 240, true]])->assertOk();
        $this->assertMed(4, 260, '2029-12-31');
    }

    public function test_editing_or_deleting_an_order_only_touches_its_own_batch(): void
    {
        $this->buy();
        $order = PurchaseOrder::first();
        $item = $order->items()->first();
        $this->assertEquals(240, $this->getJson("/purchase-orders/{$order->id}")->json('items.0.batch_sale_price'));

        $this->putJson("/purchase-orders/{$order->id}", ['items' => [['id' => $item->id, 'qty' => 12, 'purchase_price' => 185, 'sale_price' => 250, 'expiry_date' => '2029-01-31', 'batch' => 'NEW2']]])
            ->assertJson(['success' => true]);
        $this->assertMed(17, 200, '2027-06-30', 150);
        $this->assertSame([[5, 200.0, '2027-06-30'], [12, 250.0, '2029-01-31']], $this->lots());

        $this->deleteJson("/purchase-orders/{$order->id}")->assertJson(['success' => true]);
        $this->assertMed(5, 200, '2027-06-30', 150);
        $this->assertBatchesMatchStock();
    }

    public function test_wastage_and_supplier_return_take_the_old_batch_first(): void
    {
        $this->buy();
        $this->postJson("/medicines/{$this->med->id}/wastage", ['pack_quantity' => 4])->assertOk();
        $this->assertDatabaseHas('expenses', ['amount' => 600]);
        $this->med->update(['supplier_id' => $this->supplier->id]);
        $this->post(route('returns.store'), ['medicine_id' => $this->med->id, 'quantity' => 1])->assertSessionHas('success');
        $this->assertMed(10, 240, '2028-12-31', 180);
        $this->assertBatchesMatchStock();
    }

    public function test_medicine_form_correction_and_new_batch(): void
    {
        $this->buy();
        // Correction: the batch being sold changes, the waiting one does not.
        $this->putJson("/medicines/{$this->med->id}", $this->form(['sale_price' => 210, 'pack_sale_price' => 210]))->assertOk();
        $this->assertSame([[5, 210.0, '2027-06-30'], [10, 240.0, '2028-12-31']], $this->lots());
        // Stock added as a new batch: old price and expiry stay.
        $this->putJson("/medicines/{$this->med->id}", $this->form(['stock_quantity' => 21, 'sale_price' => 280, 'pack_sale_price' => 280, 'expiry_date' => '2030-01-31', 'batch_number' => 'X', 'new_batch' => 1]))->assertOk();
        $this->assertSame([[5, 210.0, '2027-06-30'], [10, 240.0, '2028-12-31'], [6, 280.0, '2030-01-31']], $this->lots());
        $this->assertBatchesMatchStock();
    }

    public function test_batches_from_before_the_update_keep_working(): void
    {
        MedicineBatch::create(['medicine_id' => $this->med->id, 'batch_number' => 'L1', 'expiry_date' => '2028-01-31', 'quantity' => 2, 'status' => 'active']);
        MedicineBatch::create(['medicine_id' => $this->med->id, 'batch_number' => 'L2', 'expiry_date' => '2028-02-28', 'quantity' => 1, 'status' => 'queued']);
        $this->assertSame([[2, 200.0, '2027-06-30'], [2, 200.0, '2028-01-31'], [1, 200.0, '2028-02-28']], $this->lots());
        $this->buy();
        $this->assertMed(15, 200, '2027-06-30');
        $this->sell([[2, 200, true]])->assertOk();
        $this->assertMed(13, 200, '2028-01-31');
        $this->sell([[3, 200, true]])->assertOk();
        $this->assertMed(10, 240, '2028-12-31');
        $this->assertBatchesMatchStock();
    }

    public function test_random_operations_never_break_the_batches(): void
    {
        mt_srand(7);
        for ($i = 0; $i < 300; $i++) {
            $stock = (int) $this->med->fresh()->stock_quantity;
            switch (mt_rand(0, 5)) {
                case 0:
                    $this->buy(mt_rand(1, 6), mt_rand(200, 300), mt_rand(100, 190), '20' . mt_rand(27, 32) . '-0' . mt_rand(1, 9) . '-15', "R$i");
                    break;
                case 1:
                    if ($sale = Sale::where('status', 'completed')->inRandomOrder()->first()) {
                        $this->postJson("/api/sales/{$sale->invoice_number}/refund", ['type' => 'full'])->assertJson(['success' => true]);
                    }
                    break;
                case 2:
                    $this->putJson("/medicines/{$this->med->id}", $this->form(['stock_quantity' => max(0, $stock + mt_rand(-3, 3))]))->assertOk();
                    break;
                case 3:
                    if ($stock > 0) {
                        $this->postJson("/medicines/{$this->med->id}/wastage", ['loose_quantity' => 1])->assertOk();
                    }
                    break;
                default:
                    if ($stock > 0) {
                        // Bill exactly what the POS would: the lots reported by the API.
                        $need = mt_rand(1, min(8, $stock));
                        $lines = [];
                        foreach ($this->lots() ?: [[$stock, (float) $this->med->fresh()->sale_price]] as $lot) {
                            $n = min($need, $lot[0]);
                            if ($n > 0) {
                                $lines[] = [$n, $lot[1], true];
                                $need -= $n;
                            }
                        }
                        $this->sell($lines)->assertOk();
                    }
            }
            if ($i > 0 && MedicineBatch::exists()) {
                $this->assertBatchesMatchStock();
            }
        }
    }
}
