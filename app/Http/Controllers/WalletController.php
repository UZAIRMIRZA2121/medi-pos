<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\Shift;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function index()
    {
        $wallets = Wallet::all();
        return response()->json(['wallets' => $wallets]);
    }

    public function transfer(Request $request)
    {
        $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
            'type' => 'required|in:in,out', // 'in' = cash out of drawer to wallet, 'out' = cash into drawer from wallet
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string'
        ]);

        $activeShift = Shift::where('status', 'open')->where('staff_id', session('staff_id') ?: auth()->id())->first();
        if (!$activeShift) {
            // Also check for null staff_id if it's admin that opened it
            $activeShift = Shift::where('status', 'open')->first();
            if (!$activeShift) {
                return response()->json(['message' => 'No active shift found.'], 422);
            }
        }

        DB::beginTransaction();
        try {
            $wallet = Wallet::findOrFail($request->wallet_id);
            
            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'shift_id' => $activeShift->id,
                'type' => $request->type,
                'amount' => $request->amount,
                'description' => $request->description
            ]);

            if ($request->type === 'in') {
                $wallet->balance += $request->amount;
            } else {
                $wallet->balance -= $request->amount;
            }
            $wallet->save();

            DB::commit();
            return response()->json(['message' => 'Transfer completed successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}
