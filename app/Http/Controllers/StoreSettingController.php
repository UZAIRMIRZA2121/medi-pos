<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StoreSettingController extends Controller
{
    public function index()
    {
        $settings = \App\Models\BusinessSetting::firstOrCreate(
            ['user_id' => auth()->id()],
            ['tax' => 0, 'discount' => 0]
        );
        $printSetting = \App\Models\PrintSetting::first();
        
        $storeId = auth()->user()->type === 'store' ? auth()->id() : auth()->user()->parent_id;
        $subscription = \App\Models\Subscription::with('package')->where('user_id', $storeId)->latest()->first();
        $storeUser = \App\Models\User::with('package')->find($storeId);
        $lastPaymentRequest = \App\Models\PaymentRequest::where('user_id', $storeId)->latest()->first();

        return view('settings.store', compact('settings', 'printSetting', 'subscription', 'storeUser', 'lastPaymentRequest'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tax' => 'required|numeric|min:0|max:100',
            'discount' => 'required|numeric|min:0|max:100',
            'purchase_discount' => 'nullable|numeric|min:0|max:100',
            'payment_qr_code' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'fbr_pos_id' => 'nullable|string|max:255',
            'fbr_token' => 'nullable|string|max:255',
            'day_opening' => 'required|integer|min:1|max:31',
            'day_closing' => 'required|integer|min:1|max:31',
            'time_opening' => 'required|date_format:H:i',
            'time_closing' => 'required|date_format:H:i',
        ]);
        
        $data = [
            'tax' => $request->tax, 
            'discount' => $request->discount,
            'purchase_discount' => $request->purchase_discount ?? 0,
            'auto_print' => $request->has('auto_print'),
            'fbr_enabled' => $request->has('fbr_enabled'),
            'fbr_pos_id' => $request->fbr_pos_id,
            'fbr_token' => $request->fbr_token,
            'fbr_mode' => $request->fbr_mode ?? 'sandbox',
            'day_opening' => $request->day_opening,
            'day_closing' => $request->day_closing,
            'time_opening' => $request->time_opening,
            'time_closing' => $request->time_closing,
        ];
        
        if ($request->hasFile('payment_qr_code')) {
            $path = $request->file('payment_qr_code')->store('settings', 'public');
            $data['payment_qr_code'] = $path;
        }

        $settings = \App\Models\BusinessSetting::updateOrCreate(
            ['user_id' => auth()->id()],
            $data
        );

        return redirect()->back()->with('success', 'Store settings updated successfully.');
    }

    public function removeQrCode()
    {
        $settings = \App\Models\BusinessSetting::where('user_id', auth()->id())->first();
        if ($settings && $settings->payment_qr_code) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($settings->payment_qr_code);
            $settings->payment_qr_code = null;
            $settings->save();
        }

        return redirect()->back()->with('success', 'QR code removed successfully.');
    }
}
