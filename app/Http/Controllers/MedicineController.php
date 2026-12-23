<?php
namespace App\Http\Controllers;
use App\Models\Medicine;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    public function index() { return view('medicines.index'); }
    /**
     * Same JSON as Medicine::with(['category', 'supplier', 'alternatives'])->get(),
     * built from plain rows. Serialising thousands of Eloquent models (and a Carbon
     * object per timestamp) took seconds; this takes a fraction of that.
     * toBase() keeps every global scope (store tenant + soft deletes).
     */
    public function apiIndex() {
        $appTz = new \DateTimeZone(config('app.timezone'));
        $utc = new \DateTimeZone('UTC');
        // Matches Eloquent's date serialisation (toJSON -> ISO-8601 in UTC with microseconds).
        $dateCols = ['created_at', 'updated_at', 'deleted_at'];
        $toArray = function ($row, array $cols) use ($appTz, $utc) {
            $arr = (array) $row;
            foreach ($cols as $col) {
                if (isset($arr[$col])) {
                    $arr[$col] = (new \DateTime($arr[$col], $appTz))->setTimezone($utc)->format('Y-m-d\TH:i:s.u\Z');
                }
            }
            return $arr;
        };

        $medicines = Medicine::query()->toBase()->get();
        $medicineIds = $medicines->pluck('id')->all();

        $categories = [];
        $categoryIds = $medicines->pluck('category_id')->filter()->unique()->values()->all();
        foreach (array_chunk($categoryIds, 2000) as $ids) {
            foreach (\App\Models\Category::query()->whereIn('id', $ids)->toBase()->get() as $row) {
                $categories[$row->id] = $toArray($row, $dateCols);
            }
        }

        $suppliers = [];
        $supplierIds = $medicines->pluck('supplier_id')->filter()->unique()->values()->all();
        foreach (array_chunk($supplierIds, 2000) as $ids) {
            foreach (\App\Models\Supplier::query()->whereIn('id', $ids)->toBase()->get() as $row) {
                $suppliers[$row->id] = $toArray($row, ['created_at', 'updated_at']);
            }
        }

        // Alternatives: same query and row order as the belongsToMany eager load.
        $alternatives = [];
        foreach (array_chunk($medicineIds, 2000) as $ids) {
            $rows = Medicine::query()
                ->join('medicine_alternatives', 'medicines.id', '=', 'medicine_alternatives.alternative_id')
                ->whereIn('medicine_alternatives.medicine_id', $ids)
                ->select('medicines.*', 'medicine_alternatives.medicine_id as pivot_medicine_id', 'medicine_alternatives.alternative_id as pivot_alternative_id')
                ->toBase()->get();
            foreach ($rows as $row) {
                $alt = $toArray($row, $dateCols);
                unset($alt['pivot_medicine_id'], $alt['pivot_alternative_id']);
                $alt['pivot'] = ['medicine_id' => $row->pivot_medicine_id, 'alternative_id' => $row->pivot_alternative_id];
                $alternatives[$row->pivot_medicine_id][] = $alt;
            }
        }

        $lots = (new \App\Services\Stock\BatchStock())->lots($medicines);

        $result = [];
        foreach ($medicines as $row) {
            $med = $toArray($row, $dateCols);
            $med['category'] = $categories[$row->category_id] ?? null;
            $med['supplier'] = $suppliers[$row->supplier_id] ?? null;
            $med['alternatives'] = $alternatives[$row->id] ?? [];
            if (isset($lots[$row->id])) {
                $med['lots'] = $lots[$row->id]; // old batch first, then what follows
            }
            $result[] = $med;
        }

        return response()->json($result);
    }
    public function store(Request $request) {
        $data = $request->validate([
            "category_id" => "required|exists:categories,id",
            "supplier_id" => "nullable|exists:suppliers,id",
            "name" => "required|string",
            "generic_name" => "nullable|string",
            "company" => "nullable|string",
            "batch_number" => "nullable|string",
            "barcode" => "nullable|string",
            "purchase_price" => "required|numeric",
            "sale_price" => "required|numeric",
            "stock_quantity" => "required|integer",
            "low_stock_level" => "required|integer",
            "expiry_date" => "nullable|date",
            "mfg_date" => "nullable|date",
            "rack" => "nullable|string",
            "requires_prescription" => "boolean",
            "description" => "nullable|string",
            "pack_purchase_price" => "nullable|numeric",
            "pack_sale_price" => "nullable|numeric",
            "pack_stock_quantity" => "nullable|integer",
            "items_per_pack" => "nullable|integer",
            "alternatives" => "nullable|array",
            "alternatives.*" => "exists:medicines,id"
        ]);
        
        $alternatives = $request->input('alternatives', []);
        unset($data['alternatives']);

        $medicine = Medicine::create($data);
        $medicine->alternatives()->sync($alternatives);
        
        // Bi-directional sync
        foreach ($alternatives as $altId) {
            $altMed = Medicine::find($altId);
            if ($altMed) {
                $altMed->alternatives()->syncWithoutDetaching([$medicine->id]);
            }
        }

        return response()->json($medicine->load(["category", "supplier", "alternatives"]));
    }
    public function show(Medicine $medicine) { return response()->json($medicine->load(["category", "supplier", "alternatives"])); }
    public function update(Request $request, Medicine $medicine) {
        $data = $request->validate([
            "category_id" => "required|exists:categories,id",
            "supplier_id" => "nullable|exists:suppliers,id",
            "name" => "required|string",
            "generic_name" => "nullable|string",
            "company" => "nullable|string",
            "batch_number" => "nullable|string",
            "barcode" => "nullable|string",
            "purchase_price" => "required|numeric",
            "sale_price" => "required|numeric",
            "stock_quantity" => "nullable|integer",
            "low_stock_level" => "required|integer",
            "expiry_date" => "nullable|date",
            "mfg_date" => "nullable|date",
            "rack" => "nullable|string",
            "requires_prescription" => "boolean",
            "description" => "nullable|string",
            "pack_purchase_price" => "nullable|numeric",
            "pack_sale_price" => "nullable|numeric",
            "pack_stock_quantity" => "nullable|integer",
            "items_per_pack" => "nullable|integer",
            "new_batch" => "nullable|boolean",
            "alternatives" => "nullable|array",
            "alternatives.*" => "exists:medicines,id"
        ]);
        
        $alternatives = $request->input('alternatives', []);
        $newBatch = !empty($data['new_batch']);
        $newStock = $data['stock_quantity'] ?? null;
        unset($data['alternatives'], $data['new_batch'], $data['stock_quantity']);

        \DB::transaction(function () use ($medicine, $data, $newBatch, $newStock) {
            $stock = new \App\Services\Stock\BatchStock();
            $med = $stock->lock($medicine->id);
            $stock->settle($med);
            $added = $newStock === null ? 0 : $newStock - $med->stock_quantity;

            if ($newBatch && $added > 0 && $med->stock_quantity > 0) {
                // The added stock is a new batch: the old stock keeps its price and expiry.
                $batchFields = array_flip(array_merge(['batch_number', 'expiry_date'], $stock::PRICES));
                $med->update(array_diff_key($data, $batchFields));
                $stock->receive($med, $added, ['batch_number' => $data['batch_number'] ?? 'B-' . date('ymdHis')] + array_intersect_key($data, $batchFields));
                return;
            }

            // A correction: applies to the batch being sold now.
            $med->update($data);
            $stock->settle($med);
            if ($added !== 0) {
                $med->update(['stock_quantity' => $newStock]);
                $stock->settle($med);
            }
        });
        $medicine->refresh();
        $medicine->alternatives()->sync($alternatives);

        // Bi-directional sync
        foreach ($alternatives as $altId) {
            $altMed = Medicine::find($altId);
            if ($altMed) {
                $altMed->alternatives()->syncWithoutDetaching([$medicine->id]);
            }
        }

        return response()->json($medicine->load(["category", "supplier", "alternatives"]));
    }
    public function destroy(Medicine $medicine) {
        $medicine->delete();
        return response()->json(["message" => "Deleted"]);
    }

    public function wastage(Request $request, Medicine $medicine) {
        $request->validate([
            'pack_quantity' => 'nullable|integer|min:0',
            'loose_quantity' => 'nullable|integer|min:0',
            'reason' => 'nullable|string'
        ]);

        $packs = $request->input('pack_quantity', 0);
        $loose = $request->input('loose_quantity', 0);
        $itemsPerPack = $medicine->items_per_pack > 0 ? $medicine->items_per_pack : 1;
        $totalLostQuantity = ($packs * $itemsPerPack) + $loose;

        if ($totalLostQuantity <= 0) {
            return response()->json(['error' => 'Quantity must be greater than 0'], 422);
        }

        if ($medicine->stock_quantity < $totalLostQuantity) {
            return response()->json(['error' => 'Not enough stock to write off'], 422);
        }

        $totalLostCost = \DB::transaction(function () use ($medicine, $totalLostQuantity) {
            $stock = new \App\Services\Stock\BatchStock();
            $taken = $stock->consume($stock->lock($medicine->id), $totalLostQuantity);
            return array_sum(array_map(fn ($t) => $t['quantity'] * $t['purchase_price'], $taken));
        });

        \App\Models\Expense::create([
            'store_id' => auth()->user()->parent_id ?: auth()->id(),
            'name' => 'Medicine Wastage: ' . $medicine->name . ($request->reason ? ' (' . $request->reason . ')' : ''),
            'amount' => $totalLostCost,
            'desc' => "Wastage of $packs packs and $loose loose units.",
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        return response()->json(['message' => 'Wastage recorded successfully.']);
    }
}