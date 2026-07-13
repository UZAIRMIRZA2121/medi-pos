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
        
        $itemsPerPack = isset($data['items_per_pack']) ? $data['items_per_pack'] : $medicine->items_per_pack;
        $currentPacks = $itemsPerPack > 0 ? (int)floor($medicine->stock_quantity / $itemsPerPack) : 0;

        // Only update stock if pack_stock_quantity actually changed from the form
        if (isset($data['pack_stock_quantity']) && $data['pack_stock_quantity'] == $currentPacks) {
            unset($data['stock_quantity']);
            // Do not unset pack_stock_quantity so it gets updated in DB to stay somewhat in sync, or we can unset it.
            // Actually let's unset it so we don't just overwrite it unnecessarily, but maybe it's fine.
            unset($data['pack_stock_quantity']);
        } else if (isset($data['pack_stock_quantity'])) {
            // Adjust total stock_quantity based on the difference in packs to preserve loose items
            $diffPacks = $data['pack_stock_quantity'] - $currentPacks;
            $data['stock_quantity'] = $medicine->stock_quantity + ($diffPacks * $itemsPerPack);
        }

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