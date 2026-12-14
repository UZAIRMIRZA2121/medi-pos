<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::where('store_id', Auth::id());

        $start_date = $request->input('start_date');
        $end_date = $request->input('end_date');
        $quick_filter = $request->input('quick_filter');

        if ($quick_filter) {
            switch ($quick_filter) {
                case 'today':
                    $start_date = now()->format('Y-m-d');
                    $end_date = now()->format('Y-m-d');
                    break;
                case 'this_week':
                    // Shop week runs Saturday to Friday, same as Sales History.
                    $start_date = now()->startOfWeek(\Carbon\Carbon::SATURDAY)->format('Y-m-d');
                    $end_date = now()->endOfWeek(\Carbon\Carbon::FRIDAY)->format('Y-m-d');
                    break;
                case 'this_month':
                    $start_date = now()->startOfMonth()->format('Y-m-d');
                    $end_date = now()->endOfMonth()->format('Y-m-d');
                    break;
                case 'last_month':
                    $start_date = now()->subMonth()->startOfMonth()->format('Y-m-d');
                    $end_date = now()->subMonth()->endOfMonth()->format('Y-m-d');
                    break;
                case 'all':
                    $start_date = null;
                    $end_date = null;
                    break;
            }
        }

        if ($start_date) {
            $query->whereDate('created_at', '>=', $start_date);
        }
        
        if ($end_date) {
            $query->whereDate('created_at', '<=', $end_date);
        }

        if ($request->has('search') && !empty($request->search)) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $per_page = $request->input('per_page', 10);
        
        $total_expense = (clone $query)->sum('amount');
        $pending_expense = (clone $query)->where('status', 'pending')->sum('amount');
        $paid_expense = (clone $query)->where('status', 'paid')->sum('amount');

        $expenses = $query->latest()->paginate($per_page)->appends($request->all());

        return view('expenses.index', compact('expenses', 'start_date', 'end_date', 'quick_filter', 'total_expense', 'pending_expense', 'paid_expense'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'desc' => 'nullable|string',
            'img' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'required|in:paid,pending',
        ]);

        $data = $request->except('img');
        $data['store_id'] = Auth::id();

        $activeShift = \App\Models\Shift::where('status', 'open')->where('staff_id', session('staff_id'))->first();
        if ($activeShift) {
            $data['shift_id'] = $activeShift->id;
        }

        if ($request->hasFile('img')) {
            $data['img'] = $request->file('img')->store('expenses', 'public');
        }

        if ($data['status'] === 'paid') {
            $data['paid_at'] = now();
        }

        Expense::create($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Expense created successfully.']);
        }

        return redirect()->back()->with('success', 'Expense created successfully.');
    }

    public function update(Request $request, Expense $expense)
    {
        if ($expense->store_id != Auth::id()) {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'desc' => 'nullable|string',
            'img' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'required|in:paid,pending',
        ]);

        $data = $request->except('img');

        if ($request->hasFile('img')) {
            if ($expense->img) {
                Storage::disk('public')->delete($expense->img);
            }
            $data['img'] = $request->file('img')->store('expenses', 'public');
        }

        if ($data['status'] === 'paid' && $expense->status !== 'paid') {
            $data['paid_at'] = now();
        } elseif ($data['status'] === 'pending') {
            $data['paid_at'] = null;
        }

        $expense->update($data);

        return redirect()->back()->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        if ($expense->store_id != Auth::id()) {
            abort(403);
        }

        if ($expense->img) {
            Storage::disk('public')->delete($expense->img);
        }

        $expense->delete();

        return redirect()->back()->with('success', 'Expense deleted successfully.');
    }

    public function updateStatus(Request $request, Expense $expense)
    {
        if ($expense->store_id != Auth::id()) {
            abort(403);
        }

        $request->validate(['status' => 'required|in:paid,pending']);
        $expense->status = $request->status;
        
        if ($expense->status === 'paid') {
            $expense->paid_at = now();
        } else {
            $expense->paid_at = null;
        }
        
        $expense->save();
        
        $query = Expense::where('store_id', \Illuminate\Support\Facades\Auth::id());
        $total_expense = (clone $query)->sum('amount');
        $pending_expense = (clone $query)->where('status', 'pending')->sum('amount');
        $paid_expense = (clone $query)->where('status', 'paid')->sum('amount');

        return response()->json([
            'success' => true, 
            'message' => 'Status updated',
            'paid_at' => $expense->paid_at ? $expense->paid_at->format('Y-m-d H:i') : '-',
            'total_expense' => number_format($total_expense, 2),
            'pending_expense' => number_format($pending_expense, 2),
            'paid_expense' => number_format($paid_expense, 2)
        ]);
    }
    public function apiIndex()
    {
        $expenses = Expense::where('store_id', Auth::id())->latest()->get();
        return response()->json($expenses);
    }
}
