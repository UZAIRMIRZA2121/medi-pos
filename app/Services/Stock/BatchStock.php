<?php

namespace App\Services\Stock;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\SaleItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Stock by batch: the old batch sells first, at its own price and expiry. When it is
 * finished the next batch becomes active and its batch number, expiry and prices are
 * copied to the medicine, which is what the POS and all lists show.
 *
 * Rules kept by settle():
 *  - the open batches add up to medicines.stock_quantity;
 *  - exactly one open batch is 'active' (being sold), the rest are 'queued';
 *  - the medicine row shows the active batch.
 *
 * Queue order: the active batch, then earliest expiry, then oldest.
 * Call the writing methods inside a database transaction.
 */
class BatchStock
{
    const PRICES = ['purchase_price', 'sale_price', 'pack_purchase_price', 'pack_sale_price'];

    /** Fresh copy of the medicine, locked against another till selling it at the same time. */
    public function lock(int $medicineId): ?Medicine
    {
        return Medicine::withTrashed()->lockForUpdate()->find($medicineId);
    }

    /** @return Collection<int, MedicineBatch> batches with stock, in selling order */
    public function open(Medicine $medicine): Collection
    {
        return MedicineBatch::where('medicine_id', $medicine->id)
            ->where('status', '!=', 'exhausted')
            ->where('quantity', '>', 0)
            ->orderByRaw("CASE status WHEN 'active' THEN 0 ELSE 1 END")
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->get();
    }

    /** Bring batches in line with the medicine's stock (also adopts stock from before batches had prices). */
    public function settle(Medicine $medicine): void
    {
        $open = $this->open($medicine);
        foreach ($open as $batch) {
            $missing = [];
            foreach (self::PRICES as $field) {
                if ($batch->$field === null) {
                    $missing[$field] = $medicine->$field;
                }
            }
            if ($missing) {
                $batch->update($missing);
            }
        }

        $difference = max(0, (int) $medicine->stock_quantity) - (int) $open->sum('quantity');
        $front = $open->first();
        if ($front && $front->status === 'active' && ($difference <= 0 || $this->sameLot($front, $medicine))) {
            // The medicine row wins for the batch being sold (edited by hand or by cloud sync).
            $front->update($this->rowValues($medicine));
        }

        if ($difference > 0) {
            // Stock without a batch (opening stock, or typed in by hand) is what the medicine row describes.
            if ($front && $front->status === 'active' && $this->sameLot($front, $medicine)) {
                $front->increment('quantity', $difference);
            } else {
                MedicineBatch::where('medicine_id', $medicine->id)->where('status', 'active')->update(['status' => 'queued']);
                MedicineBatch::create($this->rowValues($medicine) + [
                    'medicine_id' => $medicine->id,
                    'quantity' => $difference,
                    'status' => 'active',
                ]);
            }
        } elseif ($difference < 0) {
            $this->takeFrom($open, -$difference);
        }

        $this->promote($medicine);
    }

    /**
     * Take stock out: sale, wastage, return to supplier.
     *
     * @return array<int, array{batch_id:int, quantity:int, sale_price:float, purchase_price:float}>
     */
    public function consume(Medicine $medicine, int $quantity): array
    {
        $this->settle($medicine);
        $taken = $this->takeFrom($this->open($medicine), $quantity);
        $medicine->stock_quantity -= $quantity;
        $medicine->save();
        $this->promote($medicine);

        return $taken;
    }

    /** New stock arrives. It waits in the queue while older stock is left. */
    public function receive(Medicine $medicine, int $units, array $attributes): MedicineBatch
    {
        $this->settle($medicine);
        $medicine->stock_quantity += $units;
        $medicine->save();

        $values = array_filter($attributes, fn ($v) => $v !== null && $v !== '') + $this->rowValues($medicine);
        $batch = MedicineBatch::create($values + [
            'medicine_id' => $medicine->id,
            'quantity' => $units,
            'status' => 'queued',
        ]);
        $this->promote($medicine);
        if ((int) $medicine->stock_quantity !== (int) $this->open($medicine)->sum('quantity')) {
            $this->settle($medicine); // stock was below zero before
        }

        return $batch->refresh();
    }

    /** Change one batch (purchase order edited). $unitsDiff is added to its quantity and to the stock. */
    public function amend(Medicine $medicine, MedicineBatch $batch, int $unitsDiff, array $attributes): void
    {
        $this->settle($medicine);
        $batch->refresh();
        $batch->update($attributes);
        $wasActive = $batch->status === 'active';

        if ($unitsDiff !== 0) {
            $medicine->stock_quantity += $unitsDiff;
            $medicine->save();
            $quantity = max(0, $batch->quantity + $unitsDiff);
            $batch->update([
                'quantity' => $quantity,
                'status' => $quantity === 0 ? 'exhausted' : ($batch->status === 'exhausted' ? 'queued' : $batch->status),
            ]);
        }
        if ($wasActive && $batch->quantity > 0) {
            $this->show($medicine, $batch);
        }
        $this->promote($medicine);
        $this->settle($medicine);
    }

    /** Remember which batches a sale line was taken from. */
    public function record(SaleItem $item, array $taken): void
    {
        $now = now();
        DB::table('sale_item_batches')->insert(array_map(fn ($t) => [
            'sale_item_id' => $item->id,
            'medicine_batch_id' => $t['batch_id'],
            'quantity' => $t['quantity'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $taken));
    }

    /** Refund or invoice edit: put units of a sale line back into the batches they came from. */
    public function restore(SaleItem $item, int $quantity): void
    {
        $medicine = $this->lock($item->medicine_id);
        if (!$medicine || $quantity <= 0) {
            return;
        }
        $this->settle($medicine);
        $medicine->stock_quantity += $quantity;
        $medicine->save();

        $rows = DB::table('sale_item_batches')->where('sale_item_id', $item->id)->orderByDesc('id')->get();
        foreach ($rows as $row) {
            if ($quantity <= 0) {
                break;
            }
            $units = min($quantity, $row->quantity);
            $units === (int) $row->quantity
                ? DB::table('sale_item_batches')->where('id', $row->id)->delete()
                : DB::table('sale_item_batches')->where('id', $row->id)->decrement('quantity', $units);
            $batch = MedicineBatch::where('medicine_id', $medicine->id)->find($row->medicine_batch_id);
            if ($batch) {
                $this->putBack($medicine, $batch, $units);
                $quantity -= $units;
            }
        }

        if ($quantity > 0) {
            // Sold before batches were recorded: current batch, else the one finished last.
            $batch = $this->open($medicine)->first()
                ?? MedicineBatch::where('medicine_id', $medicine->id)->where('status', 'exhausted')->orderByDesc('updated_at')->orderByDesc('id')->first();
            if ($batch) {
                $this->putBack($medicine, $batch, $quantity);
            }
        }
        $this->settle($medicine);
    }

    /**
     * What the POS needs to price a quantity that runs over into the next batch. Read only.
     *
     * @param Collection $medicines medicine rows (plain or models)
     * @return array<int, array> medicine id => lots in selling order; only medicines with more than one lot
     */
    public function lots(Collection $medicines): array
    {
        $result = [];
        foreach ($medicines->chunk(2000) as $chunk) {
            $batches = DB::table('medicine_batches')
                ->whereIn('medicine_id', $chunk->pluck('id')->all())
                ->where('status', '!=', 'exhausted')
                ->where('quantity', '>', 0)
                ->orderByRaw("CASE status WHEN 'active' THEN 0 ELSE 1 END")
                ->orderBy('expiry_date')
                ->orderBy('id')
                ->get()
                ->groupBy('medicine_id');
            foreach ($chunk as $medicine) {
                $open = $batches->get($medicine->id);
                if (!$open) {
                    continue;
                }
                $lots = [];
                $loose = (int) $medicine->stock_quantity - (int) $open->sum('quantity');
                if ($loose > 0) {
                    $lots[] = ['qty' => $loose, 'sale' => (float) $medicine->sale_price, 'expiry' => $medicine->expiry_date, 'batch' => $medicine->batch_number];
                }
                $excess = max(0, -$loose); // settle() takes this from the front
                foreach ($open as $batch) {
                    $quantity = (int) $batch->quantity - $excess;
                    $excess = max(0, -$quantity);
                    if ($quantity <= 0) {
                        continue;
                    }
                    // The batch being sold is what the medicine row shows.
                    $current = !$lots && $batch->status === 'active';
                    $lots[] = [
                        'qty' => $quantity,
                        'sale' => (float) ($current ? $medicine->sale_price : ($batch->sale_price ?? $medicine->sale_price)),
                        'expiry' => $current ? $medicine->expiry_date : $batch->expiry_date,
                        'batch' => $batch->batch_number,
                    ];
                }
                if (count($lots) > 1) {
                    $result[$medicine->id] = $lots;
                }
            }
        }

        return $result;
    }

    /** Take units from the batches in order, finishing each one before the next. */
    private function takeFrom(Collection $open, int $quantity): array
    {
        $taken = [];
        foreach ($open as $batch) {
            if ($quantity <= 0) {
                break;
            }
            $units = min($quantity, (int) $batch->quantity);
            $quantity -= $units;
            $left = $batch->quantity - $units;
            $batch->update(['quantity' => $left] + ($left === 0 ? ['status' => 'exhausted'] : []));
            $taken[] = [
                'batch_id' => $batch->id,
                'quantity' => $units,
                'sale_price' => (float) $batch->sale_price,
                'purchase_price' => (float) $batch->purchase_price,
            ];
        }

        return $taken;
    }

    /** A finished batch that gets stock back is older than the current one, so it is sold first again. */
    private function putBack(Medicine $medicine, MedicineBatch $batch, int $units): void
    {
        if ($batch->quantity > 0 && $batch->status !== 'exhausted') {
            $batch->increment('quantity', $units);

            return;
        }
        MedicineBatch::where('medicine_id', $medicine->id)->where('status', 'active')->update(['status' => 'queued']);
        $batch->update(['quantity' => $units, 'status' => 'active']);
        $this->show($medicine, $batch);
    }

    /** Make the first open batch the only active one; when that is a new batch, show it on the medicine. */
    private function promote(Medicine $medicine): void
    {
        $front = $this->open($medicine)->first();
        if (!$front) {
            if ($medicine->stock_quantity <= 0 && $medicine->batch_number !== null) {
                $medicine->update(['batch_number' => null]);
            }

            return;
        }
        MedicineBatch::where('medicine_id', $medicine->id)->where('status', 'active')
            ->where('id', '!=', $front->id)->where('quantity', '>', 0)->update(['status' => 'queued']);
        if ($front->status !== 'active') {
            $front->update(['status' => 'active']);
            $this->show($medicine, $front);
        }
    }

    private function show(Medicine $medicine, MedicineBatch $batch): void
    {
        $values = ['batch_number' => $batch->batch_number, 'expiry_date' => $batch->expiry_date];
        foreach (self::PRICES as $field) {
            if ($batch->$field !== null) {
                $values[$field] = $batch->$field;
            }
        }
        $medicine->update($values);
    }

    private function rowValues(Medicine $medicine): array
    {
        return $medicine->only(array_merge(['batch_number', 'expiry_date'], self::PRICES));
    }

    private function sameLot(MedicineBatch $batch, Medicine $medicine): bool
    {
        return $batch->batch_number === $medicine->batch_number
            && substr((string) $batch->expiry_date, 0, 10) === substr((string) $medicine->expiry_date, 0, 10);
    }
}
