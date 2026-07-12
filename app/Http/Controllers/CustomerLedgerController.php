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
}
