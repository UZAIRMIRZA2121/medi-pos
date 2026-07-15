<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    public function index()
    {
        $expenses = Expense::where('store_id', Auth::id())->latest()->get();
        return view('expenses.index', compact('expenses'));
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

        return redirect()->route('expenses.index')->with('success', 'Expense created successfully.');
    }

    public function update(Request $request, Expense $expense)
    {
        if ($expense->store_id !== Auth::id()) {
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

        return redirect()->route('expenses.index')->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        if ($expense->store_id !== Auth::id()) {
            abort(403);
        }

        if ($expense->img) {
            Storage::disk('public')->delete($expense->img);
        }

        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Expense deleted successfully.');
    }

    public function updateStatus(Request $request, Expense $expense)
    {
        if ($expense->store_id !== Auth::id()) {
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

        return response()->json([
            'success' => true, 
            'message' => 'Status updated',
            'paid_at' => $expense->paid_at ? $expense->paid_at->format('Y-m-d H:i') : '-'
        ]);
    }
    public function apiIndex()
    {
        $expenses = Expense::where('store_id', Auth::id())->latest()->get();
        return response()->json($expenses);
    }
}
