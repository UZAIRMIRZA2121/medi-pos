<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function payment()
    {
        $user = auth()->user();
        
        if ($user->type === 'admin') {
            return redirect()->route('admin.users.index');
        }
        if ($user->type === 'seller') {
            return redirect()->route('seller.dashboard');
        }

        $storeId = $user->type === 'store' ? $user->id : $user->parent_id;
        $storeUser = \App\Models\User::find($storeId);



        // Check if user has ANY subscription history
        $hasAnySubscription = \App\Models\Subscription::where('user_id', $storeId)->exists();

        // 30-day Free Trial Check
        $isGracePeriod = false;
        if ($storeUser && !$hasAnySubscription) {
            // Check if user was created within the last 30 days
            if ($storeUser->created_at && $storeUser->created_at->addDays(30)->isFuture()) {
                $isGracePeriod = true;
            }
        }

        $lastSubscription = \App\Models\Subscription::where('user_id', $storeId)->latest()->first();

        $isActive = false;
        if ($lastSubscription && $lastSubscription->status === 'active') {
            if (!$lastSubscription->end_date || now()->lessThanOrEqualTo($lastSubscription->end_date)) {
                $isActive = true;
            }
        }

        if (!request()->has('upgrade') && !request()->has('renew') && ($isActive || $isGracePeriod)) {
            return redirect()->route('dashboard');
        }

        $paymentRequest = \App\Models\PaymentRequest::where('user_id', $storeId)
            ->whereIn('status', ['pending', 'rejected'])
            ->latest()
            ->first();

        $packages = null;
        if (!$storeUser->package_id || request()->has('upgrade')) {
            $packages = \App\Models\Package::where('status', 'active')->get();
        }

        return view('subscription.payment', compact('paymentRequest', 'packages', 'storeUser', 'lastSubscription'));
    }

    public function uploadProof(Request $request)
    {
        $request->validate([
            'payment_proof' => 'required|image|max:5120',
            'description' => 'nullable|string|max:1000',
            'package_id' => 'nullable|exists:packages,id',
            'includes_hosting' => 'nullable|boolean',
            'payment_method' => 'required|in:jazzcash,easypaisa,bank',
            'sender_bank_name' => 'required_if:payment_method,bank|nullable|string|max:255',
            'sender_account_name' => 'required|string|max:255',
            'sender_account_number' => 'required|string|max:255'
        ]);

        $user = auth()->user();
        $storeId = $user->type === 'store' ? $user->id : $user->parent_id;

        $store = \App\Models\User::find($storeId);
        
        $packageId = $store->package_id;
        $paymentType = 'new';
        $amount = 0;

        if (!$packageId) {
            if (!$request->package_id) {
                return redirect()->back()->with('error', 'Please select a package to subscribe to.');
            }
            $packageId = $request->package_id;
            
            // Also update the store's package to the newly selected one
            $store->package_id = $packageId;
            $store->save();
        } else {
            if ($request->package_id && $request->package_id != $packageId) {
                $paymentType = 'upgrade';
                $packageId = $request->package_id;
                
                // Update the store's package to the new one for future use
                $store->package_id = $packageId;
                $store->save();
            } else {
                $paymentType = 'renewal';
            }
        }

        $package = \App\Models\Package::find($packageId);
        $includesHosting = $request->has('includes_hosting') ? true : false;

        if ($package) {
            if ($paymentType === 'renewal') {
                if ($store->monthly_hosting_fee > 0) {
                    $amount = $store->monthly_hosting_fee;
                } elseif ($package->billing_type === 'one_time') {
                    $amount = $package->hosting_fee ?? 0;
                } else {
                    $amount = $package->price;
                }
            } else {
                // For new subscriptions or upgrades, only charge the base package price.
                // The hosting fee will start from the next month.
                $amount = $package->price;
            }
        }

        $path = $request->file('payment_proof')->store('payments', 'public');

        $includesHosting = $request->has('includes_hosting') ? true : false;

        $paymentRequestData = [
            'package_id' => $packageId,
            'payment_proof' => $path,
            'description' => $request->description,
            'includes_hosting' => $includesHosting,
            'payment_method' => $request->payment_method,
            'sender_bank_name' => $request->sender_bank_name,
            'sender_account_name' => $request->sender_account_name,
            'sender_account_number' => $request->sender_account_number,
            'amount' => $amount,
            'payment_type' => $paymentType,
            'status' => 'pending'
        ];

        $existingRejectedRequest = \App\Models\PaymentRequest::where('user_id', $storeId)
            ->where('status', 'rejected')
            ->latest()
            ->first();

        if ($existingRejectedRequest) {
            // Keep the exact same package, amount, payment type, and hosting settings from the original request
            $paymentRequestData['amount'] = $existingRejectedRequest->amount;
            $paymentRequestData['package_id'] = $existingRejectedRequest->package_id;
            $paymentRequestData['includes_hosting'] = $existingRejectedRequest->includes_hosting;
            $paymentRequestData['payment_type'] = $existingRejectedRequest->payment_type;
            
            $existingRejectedRequest->update($paymentRequestData);
        } else {
            $paymentRequestData['user_id'] = $storeId;
            \App\Models\PaymentRequest::create($paymentRequestData);
        }

        return redirect()->back()->with('success', 'Payment screenshot uploaded! An administrator will review your payment and activate your subscription shortly.');
    }
}
