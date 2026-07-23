<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\PaymentRequest;
use App\Models\Subscription;

class PaymentRequestController extends Controller
{
    public function index()
    {
        $requests = PaymentRequest::with(['user', 'package'])->latest()->get();
        return view('admin.payments.index', compact('requests'));
    }

    public function approve(PaymentRequest $paymentRequest)
    {
        $paymentRequest->update(['status' => 'approved']);

        // Subscription logic below will handle making it active again

        $subscription = Subscription::where('user_id', $paymentRequest->user_id)->first();

        $package = $paymentRequest->package;
        $endDate = null;
        
        $startDate = now();
        if ($subscription && $subscription->end_date && \Carbon\Carbon::parse($subscription->end_date)->isFuture()) {
            $startDate = \Carbon\Carbon::parse($subscription->end_date);
        }

        if ($package->id == 3) {
            $endDate = null; // Lifetime subscription
        } else {
            if ($package->active_days > 0) {
                $endDate = $startDate->copy()->addDays($package->active_days);
            } else {
                // Fallback just in case active_days is 0 but it's not a lifetime license
                $endDate = $startDate->copy()->addMonth();
            }
        }

        if ($subscription) {
            $subscription->update([
                'package_id' => $paymentRequest->package_id,
                'end_date' => $endDate,
                'amount' => $paymentRequest->amount,
                'status' => 'active',
            ]);
        } else {
            $subscription = Subscription::create([
                'user_id' => $paymentRequest->user_id,
                'package_id' => $paymentRequest->package_id,
                'start_date' => now(),
                'end_date' => $endDate,
                'amount' => $paymentRequest->amount,
                'status' => 'active',
            ]);
        }

        // Update Hosting Fees based on Package Configuration
        $storeUser = $paymentRequest->user;
        if ($storeUser) {
            $shouldChargeHosting = false;
            
            if ($package->hosting_fee_type === 'mandatory') {
                $shouldChargeHosting = true;
            } elseif ($package->hosting_fee_type === 'optional' && $paymentRequest->includes_hosting) {
                $shouldChargeHosting = true;
            }

            if ($shouldChargeHosting && $package->hosting_fee > 0) {
                $storeUser->monthly_hosting_fee = $package->hosting_fee;
                $storeUser->hosting_due_date = now()->addDays(30);
                $storeUser->save();
            }
        }

        // Generate seller commission if applicable (Only on First Payment)
        if ($storeUser && $storeUser->parent_id && $package && $package->commission > 0) {
            $seller = \App\Models\User::find($storeUser->parent_id);
            if ($seller && $seller->type === 'seller') {
                // Check if seller already received commission for this store
                $alreadyGenerated = \App\Models\SellerWallet::where('store_id', $storeUser->id)->exists();
                
                if (!$alreadyGenerated) {
                    \App\Models\SellerWallet::create([
                        'seller_id' => $seller->id,
                        'store_id' => $storeUser->id,
                        'subscription_id' => $subscription->id,
                        'c_amount' => $package->commission,
                        'status' => 'unpaid'
                    ]);
                }
            }
        }

        $endDateString = $endDate ? $endDate->format('M d, Y') : 'Lifetime';
        return back()->with('success', "Payment approved and subscription activated! The end date is now $endDateString.");
    }

    public function reject(Request $request, PaymentRequest $paymentRequest)
    {
        $request->validate(['admin_feedback' => 'required|string']);
        $paymentRequest->update([
            'status' => 'rejected',
            'admin_feedback' => $request->admin_feedback,
        ]);

        return back()->with('success', 'Payment rejected.');
    }
}
