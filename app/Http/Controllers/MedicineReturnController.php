<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MedicineReturn;
use App\Models\Medicine;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Models\Expense;
use Illuminate\Support\Facades\DB;

class MedicineReturnController extends Controller
{
    public function index()
    {
        $storeId = auth()->id();
        if (auth()->user()->parent_id) {
            $storeId = auth()->user()->parent_id;
        }

        $returns = MedicineReturn::with(['medicine', 'supplier'])
            ->orderBy('id', 'desc')
            ->get();
            
        $medicines = Medicine::get();
        $suppliers = Supplier::get();

        return view('inventory.returns', compact('returns', 'medicines', 'suppliers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'quantity' => 'required|numeric|min:1',
            'notes' => 'nullable|string'
        ]);

        $storeId = auth()->id();
        if (auth()->user()->parent_id) {
            $storeId = auth()->user()->parent_id;
        }

        DB::beginTransaction();
        try {
            $medicine = Medicine::where('id', $request->medicine_id)->firstOrFail();
            
            if ($medicine->pack_stock_quantity >= $request->quantity) {
                $medicine->pack_stock_quantity -= $request->quantity;
                $units = (int) ($request->quantity * ($medicine->items_per_pack ?: 1));
                if ($medicine->stock_quantity < $units) {
                    DB::rollBack();
                    return back()->with('error', 'Insufficient stock to return.');
                }
                // The oldest batch goes back first; the next one then starts selling.
                (new \App\Services\Stock\BatchStock())->consume($medicine, $units);
            } else {
                return back()->with('error', 'Insufficient pack stock to return.');
            }
            $medicine->save();

            MedicineReturn::create([
                'user_id' => $storeId,
                'supplier_id' => $medicine->supplier_id,
                'medicine_id' => $request->medicine_id,
                'quantity' => $request->quantity,
                'status' => 'pending',
                'reason' => 'expired',
                'notes' => $request->notes,
                'return_amount' => 0
            ]);

            DB::commit();
            return back()->with('success', 'Return claim created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error creating claim: ' . $e->getMessage());
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $storeId = auth()->id();
        if (auth()->user()->parent_id) {
            $storeId = auth()->user()->parent_id;
        }

        $return = MedicineReturn::findOrFail($id);

        if ($return->status !== 'pending') {
            return back()->with('error', 'Only pending claims can be resolved.');
        }

        $status = $request->input('status');
        
        DB::beginTransaction();
        try {
            if ($status === 'replaced') {
                $request->validate([
                    'new_expiry' => 'required|date',
                    'new_batch' => 'nullable|string'
                ]);

                $medicine = Medicine::withTrashed()->find($return->medicine_id);
                $medicine->pack_stock_quantity += $return->quantity;
                (new \App\Services\Stock\BatchStock())->receive($medicine, (int) ($return->quantity * ($medicine->items_per_pack ?: 1)), [
                    'batch_number' => $request->new_batch ?: 'RET-' . $return->id,
                    'expiry_date' => $request->new_expiry,
                ]);

                $return->status = 'replaced';
                $return->save();
                
            } elseif ($status === 'refunded') {
                $request->validate([
                    'return_amount' => 'required|numeric|min:0'
                ]);

                $amount = $request->return_amount;

                $lastLedger = \App\Models\SupplierLedger::where('supplier_id', $return->supplier_id)->orderBy('id', 'desc')->first();
                $balance = $lastLedger ? $lastLedger->balance : 0;
                $newBalance = $balance - $amount;

                SupplierLedger::create([
                    'supplier_id' => $return->supplier_id,
                    'date' => date('Y-m-d'),
                    'type' => 'refund',
                    'reference_id' => 'RET-' . $return->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'balance' => $newBalance,
                    'notes' => 'Refund for expired product (Claim #' . $return->id . ')'
                ]);

                $return->status = 'refunded';
                $return->return_amount = $amount;
                $return->save();

            } elseif ($status === 'loss') {
                $medicine = Medicine::withTrashed()->find($return->medicine_id);
                $lossAmount = $return->quantity * $medicine->pack_purchase_price;

                Expense::create([
                    'store_id' => $storeId,
                    'name' => 'Expired Stock Loss',
                    'desc' => 'Loss for expired product (Claim #' . $return->id . ')',
                    'amount' => $lossAmount,
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);

                $return->status = 'loss';
                $return->return_amount = 0;
                $return->save();
            }

            DB::commit();
            return back()->with('success', 'Claim resolved successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error resolving claim: ' . $e->getMessage());
        }
    }
}
