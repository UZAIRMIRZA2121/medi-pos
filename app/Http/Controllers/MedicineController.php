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
        
        // Allow changing stock manually from edit medicine form
        // unset($data['stock_quantity']);
        // unset($data['pack_stock_quantity']);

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
}