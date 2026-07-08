<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Shift;
use App\Models\Medicine;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed some privileges if needed, or assume admin/owner bypass
    }

    public function test_pos_requires_active_shift_when_logged_in()
    {
        $user = User::factory()->create(['type' => 'store']);

        // Navigate to POS, should see the open shift page because no shift exists
        $response = $this->actingAs($user)
            ->get(route('pos.index'));

        $response->assertStatus(200);
        $response->assertViewIs('pos.open-shift');
    }

    public function test_can_open_shift()
    {
        $user = User::factory()->create(['type' => 'store']);

        $response = $this->actingAs($user)
            ->post(route('shifts.open'), [
                'opening_balance' => 5000,
                'notes' => 'Starting morning shift'
            ]);

        $response->assertRedirect(route('pos.index'));
        
        $this->assertDatabaseHas('shifts', [
            'user_id' => $user->id,
            'opening_balance' => 5000,
            'status' => 'open',
            'notes' => 'Starting morning shift'
        ]);

        // After opening, index should load pos.billing
        $response2 = $this->actingAs($user)
            ->get(route('pos.index'));
        $response2->assertStatus(200);
        $response2->assertViewIs('pos.billing');
        $response2->assertViewHas('activeShift');
    }

    public function test_sale_checkout_associates_with_active_shift()
    {
        $user = User::factory()->create(['type' => 'store']);

        // Open shift
        $shift = Shift::create([
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_balance' => 5000,
            'status' => 'open'
        ]);

        // Create category and medicine
        $category = Category::create([
            'user_id' => $user->id,
            'name' => 'Tablets'
        ]);
        
        $medicine = Medicine::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Panadol',
            'sale_price' => 15,
            'purchase_price' => 10,
            'stock_quantity' => 100,
            'expiry_date' => '2028-12-31'
        ]);

        // Perform checkout
        $response = $this->actingAs($user)
            ->postJson(route('pos.checkout'), [
                'discount_percent' => 0,
                'tax_percent' => 0,
                'paid_amount' => 30,
                'payment_method' => 'cash',
                'items' => [
                    [
                        'medicine_id' => $medicine->id,
                        'quantity' => 2
                    ]
                ]
            ]);
        $response->assertStatus(200);

        // Verify sale was created and linked to the active shift
        $this->assertDatabaseHas('sales', [
            'shift_id' => $shift->id,
            'grand_total' => 30,
            'paid_amount' => 30,
            'payment_method' => 'cash'
        ]);
    }

    public function test_shift_summary_reports_correct_cash_flow()
    {
        $user = User::factory()->create(['type' => 'store']);

        // Open shift
        $shift = Shift::create([
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_balance' => 5000,
            'status' => 'open'
        ]);

        // Create category and medicine
        $category = Category::create([
            'user_id' => $user->id,
            'name' => 'Tablets'
        ]);
        
        $medicine = Medicine::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Panadol',
            'sale_price' => 15,
            'purchase_price' => 10,
            'stock_quantity' => 100,
            'expiry_date' => '2028-12-31'
        ]);

        // Cash Sale 30 PKR
        $this->actingAs($user)->postJson(route('pos.checkout'), [
            'discount_percent' => 0,
            'tax_percent' => 0,
            'paid_amount' => 30,
            'payment_method' => 'cash',
            'items' => [['medicine_id' => $medicine->id, 'quantity' => 2]]
        ]);

        // Card Sale 45 PKR
        $this->actingAs($user)->postJson(route('pos.checkout'), [
            'discount_percent' => 0,
            'tax_percent' => 0,
            'paid_amount' => 45,
            'payment_method' => 'card',
            'items' => [['medicine_id' => $medicine->id, 'quantity' => 3]]
        ]);

        // Check active shift summary endpoint
        $response = $this->actingAs($user)->get(route('shifts.summary'));
        $response->assertStatus(200);
        $response->assertJsonPath('summary.opening_balance', 5000);
        $response->assertJsonPath('summary.cash_sales', 30);
        $response->assertJsonPath('summary.card_sales', 45);
        $response->assertJsonPath('summary.expected_cash', 5030); // 5000 + 30
    }

    public function test_can_close_shift()
    {
        $user = User::factory()->create(['type' => 'store']);

        // Open shift
        $shift = Shift::create([
            'user_id' => $user->id,
            'opened_at' => now(),
            'opening_balance' => 5000,
            'status' => 'open'
        ]);

        // Close shift
        $response = $this->actingAs($user)->postJson(route('shifts.close'), [
            'closing_balance' => 5000,
            'notes' => 'Evening checkout clear'
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verify shift is closed in DB
        $this->assertDatabaseHas('shifts', [
            'id' => $shift->id,
            'closing_balance' => 5000,
            'status' => 'closed',
            'notes' => 'Evening checkout clear'
        ]);
    }
}
