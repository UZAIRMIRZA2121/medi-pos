<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CustomerLedgerController extends Controller
{
    public function index($customerId) {
        $customer = \App\Models\Customer::findOrFail($customerId);
        $ledgers = $customer->ledgers()->orderBy('id', 'desc')->get();
        return response()->json([
            'customer' => $customer,
            'balance' => $customer->balance,
            'ledgers' => $ledgers
        ]);
    }

    public function addPayment(Request $request, $customerId) {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'string',
            'date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $customer = \App\Models\Customer::findOrFail($customerId);

        \DB::beginTransaction();
        try {
            $activeShift = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();
            
            $paymentData = [
                'customer_id' => $customer->id,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method ?? 'cash',
                'date' => $request->date,
                'notes' => $request->notes
            ];

            if ($activeShift) {
                $paymentData['shift_id'] = $activeShift->id;
            }

            $payment = \App\Models\CustomerPayment::create($paymentData);

            $prevBalance = $customer->balance;
            $newBalance = $prevBalance - $request->amount;

            \App\Models\CustomerLedger::create([
                'customer_id' => $customer->id,
                'shift_id' => $activeShift ? $activeShift->id : null,
                'date' => $request->date,
                'type' => 'payment',
                'reference_id' => 'PAY-' . str_pad($payment->id, 4, '0', STR_PAD_LEFT),
                'debit' => 0,
                'credit' => $request->amount,
                'balance' => $newBalance,
                'notes' => $request->notes ?? 'Payment received'
            ]);

            \DB::commit();
            return response()->json(['success' => true, 'message' => 'Payment added successfully.']);
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function addBalance(Request $request, $customerId) {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $customer = \App\Models\Customer::findOrFail($customerId);

        \DB::beginTransaction();
        try {
            $activeShift = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();
            $prevBalance = $customer->balance;
            $newBalance = $prevBalance + $request->amount;

            \App\Models\CustomerLedger::create([
                'customer_id' => $customer->id,
                'shift_id' => $activeShift ? $activeShift->id : null,
                'date' => $request->date,
                'type' => 'sale', // Treating manual balance addition similar to a charge (sale) for now
                'reference_id' => 'BAL-ADD',
                'debit' => $request->amount,
                'credit' => 0,
                'balance' => $newBalance,
                'notes' => $request->notes ?? 'Manual balance addition'
            ]);

            \DB::commit();
            return response()->json(['success' => true, 'message' => 'Balance added successfully.']);
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function refundPayment(Request $request, $customerId) {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $customer = \App\Models\Customer::findOrFail($customerId);

        \DB::beginTransaction();
        try {
            $activeShift = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();
            
            // Refund means we are giving cash back to the customer, 
            // so their balance (how much they owe us / how much advance they have) increases.
            $prevBalance = $customer->balance;
            $newBalance = $prevBalance + $request->amount;

            \App\Models\CustomerLedger::create([
                'customer_id' => $customer->id,
                'shift_id' => $activeShift ? $activeShift->id : null,
                'date' => $request->date,
                'type' => 'refund',
                'reference_id' => 'REF-' . strtoupper(uniqid()),
                'debit' => $request->amount,
                'credit' => 0,
                'balance' => $newBalance,
                'notes' => $request->notes ?? 'Refund of cash advance'
            ]);

            // Update customer balance model if needed (balance is an accessor or field? 
            // In the previous methods, it looks like balance is updated automatically via accessor or observer?
            // Let's verify if addBalance or addPayment manually updates $customer->balance or saves it.)
            
            \DB::commit();
            return response()->json(['success' => true, 'message' => 'Refund processed successfully.']);
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function update(Request $request, $customerId, $ledgerId) {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $ledger = \App\Models\CustomerLedger::where('customer_id', $customerId)->findOrFail($ledgerId);

        \DB::beginTransaction();
        try {
            $ledger->date = $request->date;
            $ledger->notes = $request->notes;
            
            // Depending on the type of entry, update either debit or credit
            if ($ledger->debit > 0) {
                $ledger->debit = $request->amount;
            } else if ($ledger->credit > 0) {
                $ledger->credit = $request->amount;
            } else {
                // If both are 0, this might be a zero amount entry, so we need to know its type
                if ($ledger->type === 'payment') {
                    $ledger->credit = $request->amount;
                } else {
                    $ledger->debit = $request->amount;
                }
            }
            $ledger->save();

            $this->recalculateBalances($customerId);

            \DB::commit();
            return response()->json(['success' => true, 'message' => 'Ledger entry updated successfully.']);
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroy($customerId, $ledgerId) {
        $ledger = \App\Models\CustomerLedger::where('customer_id', $customerId)->findOrFail($ledgerId);

        \DB::beginTransaction();
        try {
            $ledger->delete();
            $this->recalculateBalances($customerId);

            \DB::commit();
            return response()->json(['success' => true, 'message' => 'Ledger entry deleted successfully.']);
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    private function recalculateBalances($customerId) {
        // Fetch all ledgers for this customer ordered by date ASC, then ID ASC
        $ledgers = \App\Models\CustomerLedger::where('customer_id', $customerId)
                        ->orderBy('date', 'asc')
                        ->orderBy('id', 'asc')
                        ->get();
        
        $runningBalance = 0;
        foreach ($ledgers as $l) {
            // Debit increases balance (customer owes more / advance is less)
            // Credit decreases balance (customer pays / advance is more)
            $runningBalance = $runningBalance + $l->debit - $l->credit;
            $l->balance = $runningBalance;
            $l->save();
        }
    }
}
