<?php
namespace App\Http\Controllers;
use App\Models\Medicine;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    public function index() { return view('medicines.index'); }
    public function apiIndex() { return response()->json(Medicine::with(["category", "supplier", "alternatives"])->get()); }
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
            "alternatives" => "nullable|array",
            "alternatives.*" => "exists:medicines,id"
        ]);
        
        $alternatives = $request->input('alternatives', []);
        unset($data['alternatives']);
        


        $medicine->update($data);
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

        $medicine->stock_quantity -= $totalLostQuantity;
        $medicine->save();

        $costPricePerBaseUnit = $medicine->purchase_price;
        $totalLostCost = $totalLostQuantity * $costPricePerBaseUnit;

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