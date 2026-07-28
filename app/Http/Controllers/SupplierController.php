<?php
namespace App\Http\Controllers;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index() { return view('suppliers.index'); }
    public function apiIndex() { 
        $suppliers = Supplier::all()->map(function($supplier) {
            $supplier->debit = \App\Models\SupplierLedger::where('supplier_id', $supplier->id)->sum('debit');
            $supplier->credit = \App\Models\SupplierLedger::where('supplier_id', $supplier->id)->sum('credit');
            $lastLedger = \App\Models\SupplierLedger::where('supplier_id', $supplier->id)->orderBy('id', 'desc')->first();
            $supplier->balance = $lastLedger ? $lastLedger->balance : 0;
            return $supplier;
        });
        return response()->json($suppliers); 
    }
    public function store(Request $request) {
        $data = $request->validate(["name" => "required|string", "company_name" => "nullable|string", "phone" => "required|string", "email" => "nullable|email", "address" => "nullable|string", "notes" => "nullable|string"]);
        $supplier = Supplier::create($data);
        $supplier->debit = 0;
        $supplier->credit = 0;
        $supplier->balance = 0;
        return response()->json($supplier);
    }
    public function show(Supplier $supplier) { 
        $supplier->debit = \App\Models\SupplierLedger::where('supplier_id', $supplier->id)->sum('debit');
        $supplier->credit = \App\Models\SupplierLedger::where('supplier_id', $supplier->id)->sum('credit');
        $lastLedger = \App\Models\SupplierLedger::where('supplier_id', $supplier->id)->orderBy('id', 'desc')->first();
        $supplier->balance = $lastLedger ? $lastLedger->balance : 0;
        return response()->json($supplier); 
    }
    public function update(Request $request, Supplier $supplier) {
        $data = $request->validate(["name" => "required|string", "company_name" => "nullable|string", "phone" => "required|string", "email" => "nullable|email", "address" => "nullable|string", "notes" => "nullable|string"]);
        $supplier->update($data);
        $supplier->debit = \App\Models\SupplierLedger::where('supplier_id', $supplier->id)->sum('debit');
        $supplier->credit = \App\Models\SupplierLedger::where('supplier_id', $supplier->id)->sum('credit');
        $lastLedger = \App\Models\SupplierLedger::where('supplier_id', $supplier->id)->orderBy('id', 'desc')->first();
        $supplier->balance = $lastLedger ? $lastLedger->balance : 0;
        return response()->json($supplier);
    }
    public function destroy(Supplier $supplier) {
        $supplier->delete();
        return response()->json(["message" => "Deleted"]);
    }
    public function getLedger($id) {
        $ledger = \App\Models\SupplierLedger::where('supplier_id', $id)
            ->orderBy('id', 'desc')
            ->get();
        return response()->json($ledger);
    }

    public function storePayment(Request $request, $id) {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $lastLedger = \App\Models\SupplierLedger::where('supplier_id', $id)->orderBy('id', 'desc')->first();
        $balance = $lastLedger ? $lastLedger->balance : 0;
        
        $newBalance = $balance - $request->amount;
        $activeShift = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();

        $ledger = \App\Models\SupplierLedger::create([
            'supplier_id' => $id,
            'shift_id' => $activeShift ? $activeShift->id : null,
            'date' => $request->date,
            'type' => 'payment',
            'reference_id' => 'PAY-' . time(),
            'debit' => $request->amount,
            'credit' => 0,
            'balance' => $newBalance,
            'notes' => $request->notes
        ]);

        return response()->json(['success' => true, 'message' => 'Payment added successfully.', 'ledger' => $ledger]);
    }

    public function storeReceivePayment(Request $request, $id) {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $lastLedger = \App\Models\SupplierLedger::where('supplier_id', $id)->orderBy('id', 'desc')->first();
        $balance = $lastLedger ? $lastLedger->balance : 0;
        
        $newBalance = $balance + $request->amount;
        $activeShift = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();

        $ledger = \App\Models\SupplierLedger::create([
            'supplier_id' => $id,
            'shift_id' => $activeShift ? $activeShift->id : null,
            'date' => $request->date,
            'type' => 'receipt',
            'reference_id' => 'REC-' . time(),
            'debit' => 0,
            'credit' => $request->amount,
            'balance' => $newBalance,
            'notes' => $request->notes
        ]);

        return response()->json(['success' => true, 'message' => 'Payment received successfully.', 'ledger' => $ledger]);
    }

    public function updateLedger(Request $request, $supplierId, $ledgerId) {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $ledger = \App\Models\SupplierLedger::where('supplier_id', $supplierId)->findOrFail($ledgerId);

        \DB::beginTransaction();
        try {
            $ledger->date = $request->date;
            $ledger->notes = $request->notes;
            
            if ($ledger->debit > 0) {
                $ledger->debit = $request->amount;
            } else if ($ledger->credit > 0) {
                $ledger->credit = $request->amount;
            } else {
                if ($ledger->type === 'payment') {
                    $ledger->debit = $request->amount;
                } else {
                    $ledger->credit = $request->amount;
                }
            }
            $ledger->save();

            $this->recalculateBalances($supplierId);

            \DB::commit();
            return response()->json(['success' => true, 'message' => 'Ledger entry updated successfully.']);
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function deleteLedger($supplierId, $ledgerId) {
        $ledger = \App\Models\SupplierLedger::where('supplier_id', $supplierId)->findOrFail($ledgerId);

        \DB::beginTransaction();
        try {
            $ledger->delete();
            $this->recalculateBalances($supplierId);

            \DB::commit();
            return response()->json(['success' => true, 'message' => 'Ledger entry deleted successfully.']);
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    private function recalculateBalances($supplierId) {
        $ledgers = \App\Models\SupplierLedger::where('supplier_id', $supplierId)
                        ->orderBy('date', 'asc')
                        ->orderBy('id', 'asc')
                        ->get();
        
        $runningBalance = 0;
        foreach ($ledgers as $l) {
            // Debit (payment) decreases balance, Credit (purchase) increases balance
            $runningBalance = $runningBalance + $l->credit - $l->debit;
            $l->balance = $runningBalance;
            $l->save();
        }
    }
}