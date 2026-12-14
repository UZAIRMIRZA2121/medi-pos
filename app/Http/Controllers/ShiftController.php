<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\CustomerPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShiftController extends Controller
{
    public function index()
    {
        $shifts = Shift::with('staff')->latest()->paginate(15);
        foreach ($shifts as $shift) {
            $shift->expected_cash = $this->calculateShiftSummary($shift)['expected_cash'];
        }
        return view('shifts.index', compact('shifts'));
    }

    public function show($id)
    {
        $shift = Shift::with('staff')->findOrFail($id);
        
        $summary = $this->calculateShiftSummary($shift);
        
        $sales = Sale::with('customer', 'staff')->where('shift_id', $shift->id)->latest()->get();
        $expenses = Expense::where('shift_id', $shift->id)->latest()->get();
        $payments = CustomerPayment::with('customer')->where('shift_id', $shift->id)->latest()->get();
        $refunds = \App\Models\SaleRefund::with('sale.customer')->where('shift_id', $shift->id)->latest()->get();

        return view('shifts.show', compact('shift', 'summary', 'sales', 'expenses', 'payments', 'refunds'));
    }

    public function open(Request $request)
    {
        $request->validate([
            'opening_balance' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $existingShift = Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();
        if ($existingShift) {
            return redirect()->route('pos.index')->with('error', 'A shift is already open.');
        }

        Shift::create([
            'staff_id' => session('staff_id'),
            'opened_at' => now(),
            'opening_balance' => $request->opening_balance,
            'status' => 'open',
            'notes' => $request->notes,
        ]);

        return redirect()->route('pos.index')->with('success', 'Shift opened successfully.');
    }

    public function close(Request $request)
    {
        \App\Services\License\Checks\ShiftSeal::verify();

        $request->validate([
            'closing_balance' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'shift_id' => 'nullable|exists:shifts,id',
        ]);

        if ($request->has('shift_id') && $request->shift_id) {
            $shift = Shift::where('status', 'open')->where('id', $request->shift_id)->first();
        } else {
            $shift = Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();
        }
        
        if (!$shift) {
            return response()->json(['success' => false, 'message' => 'No active shift found.'], 422);
        }

        $summary = $this->calculateShiftSummary($shift);
        $expectedCash = $summary['expected_cash'];
        $diff = $request->closing_balance - $expectedCash;

        $shift->update([
            'closed_at' => now(),
            'closing_balance' => $request->closing_balance,
            'status' => 'closed',
            'notes' => $request->notes ? ($shift->notes ? $shift->notes . "\n" . $request->notes : $request->notes) : $shift->notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Shift closed successfully.',
            'redirect' => route('pos.index')
        ]);
    }

    public function summary(Request $request)
    {
        if ($request->has('shift_id') && $request->shift_id) {
            $shift = Shift::where('status', 'open')->where('id', $request->shift_id)->first();
        } else {
            $shift = Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();
        }
        
        if (!$shift) {
            return response()->json(['success' => false, 'message' => 'No active shift found.'], 404);
        }

        $summary = $this->calculateShiftSummary($shift);
        
        return response()->json([
            'success' => true,
            'shift' => $shift,
            'summary' => $summary
        ]);
    }

    private function calculateShiftSummary(Shift $shift)
    {
        $cashSalesOriginal = Sale::where('shift_id', $shift->id)
            ->where('payment_method', 'cash')
            ->selectRaw('SUM(paid_amount - return_amount) as total')
            ->first()->total ?? 0;

        $refundsForThisShiftSales = \App\Models\SaleRefund::whereHas('sale', function($q) use ($shift) {
            $q->where('shift_id', $shift->id);
        })->sum('amount');

        $cashSales = $cashSalesOriginal + $refundsForThisShiftSales;

        $cardSales = Sale::where('shift_id', $shift->id)
            ->where('status', '!=', 'refunded')
            ->where('payment_method', 'card')
            ->selectRaw('SUM(paid_amount - return_amount) as total')
            ->first()->total ?? 0;

        $onlineSales = Sale::where('shift_id', $shift->id)
            ->where('status', '!=', 'refunded')
            ->where('payment_method', 'online')
            ->selectRaw('SUM(paid_amount - return_amount) as total')
            ->first()->total ?? 0;

        $customerCashPayments = CustomerPayment::where('shift_id', $shift->id)
            ->where('payment_method', 'cash')
            ->sum('amount');

        $customerCardPayments = CustomerPayment::where('shift_id', $shift->id)
            ->where('payment_method', 'card')
            ->sum('amount');

        $customerOnlinePayments = CustomerPayment::where('shift_id', $shift->id)
            ->where('payment_method', 'online')
            ->sum('amount');

        $expensesPaid = Expense::where('shift_id', $shift->id)
            ->where('status', 'paid')
            ->sum('amount');

        $ledgerSales = Sale::where('shift_id', $shift->id)
            ->where('status', '!=', 'refunded')
            ->get()
            ->sum(function($sale) {
                return max(0, $sale->grand_total - $sale->paid_amount);
            });

        $ledgerPayments = \App\Models\CustomerLedger::where('shift_id', $shift->id)
            ->sum('credit');

        $ledgerCharges = \App\Models\CustomerLedger::where('shift_id', $shift->id)
            ->sum('debit');

        $ledgerNet = $ledgerCharges - $ledgerPayments;

        $refundsPaid = \App\Models\SaleRefund::where('shift_id', $shift->id)
            ->sum('amount');

        $supplierPaymentsPaid = \App\Models\SupplierLedger::where('shift_id', $shift->id)
            ->where('type', 'payment')
            ->sum('debit');

        $supplierPaymentsReceived = \App\Models\SupplierLedger::where('shift_id', $shift->id)
            ->where('type', 'receipt')
            ->sum('credit');

        $customerRefundsPaid = \App\Models\CustomerLedger::where('shift_id', $shift->id)
            ->where('type', 'refund')
            ->sum('debit');

        $cashReceivedFromWallets = \App\Models\WalletTransaction::where('shift_id', $shift->id)
            ->where('type', 'out') // 'out' of wallet = 'in' to drawer
            ->sum('amount');

        $cashSentToWallets = \App\Models\WalletTransaction::where('shift_id', $shift->id)
            ->where('type', 'in') // 'in' to wallet = 'out' of drawer
            ->sum('amount');

        $expectedCash = $shift->opening_balance + $cashSales + $customerCashPayments + $supplierPaymentsReceived + $cashReceivedFromWallets - $refundsPaid - $customerRefundsPaid - $expensesPaid - $supplierPaymentsPaid - $cashSentToWallets;

        return [
            'opening_balance' => (float)$shift->opening_balance,
            'cash_sales' => (float)$cashSales,
            'card_sales' => (float)$cardSales,
            'online_sales' => (float)$onlineSales,
            'customer_cash_payments' => (float)$customerCashPayments,
            'customer_card_payments' => (float)$customerCardPayments,
            'customer_online_payments' => (float)$customerOnlinePayments,
            'ledger_sales' => (float)$ledgerSales,
            'ledger_payments' => (float)$ledgerPayments,
            'ledger_charges' => (float)$ledgerCharges,
            'ledger_net' => (float)$ledgerNet,
            'expenses_paid' => (float)$expensesPaid,
            'refunds_paid' => (float)$refundsPaid,
            'customer_refunds_paid' => (float)$customerRefundsPaid,
            'supplier_payments_paid' => (float)$supplierPaymentsPaid,
            'supplier_payments_received' => (float)$supplierPaymentsReceived,
            'cash_received_from_wallets' => (float)$cashReceivedFromWallets,
            'cash_sent_to_wallets' => (float)$cashSentToWallets,
            'expected_cash' => (float)$expectedCash,
            'total_sales' => (float)($cashSales + $cardSales + $onlineSales),
            'total_customer_payments' => (float)($customerCashPayments + $customerCardPayments + $customerOnlinePayments),
        ];
    }
}
