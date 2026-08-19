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
            'withholding_tax' => 'required|numeric|min:0|max:100',
            'discount' => 'required|numeric|min:0|max:100',
            'purchase_discount' => 'nullable|numeric|min:0|max:100',
            'payment_qr_code' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'fbr_pos_id' => 'nullable|string|max:255',
            'fbr_token' => 'nullable|string|max:255',
            'day_opening' => 'required|integer|min:1|max:31',
            'day_closing' => 'required|integer|min:1|max:31',
            'time_opening' => 'required|date_format:H:i',
            'time_closing' => 'required|date_format:H:i',
            'whatsapp_api_url' => 'nullable|url|max:255',
            'whatsapp_instance_id' => 'nullable|string|max:255',
            'whatsapp_access_token' => 'nullable|string|max:255',
        ]);
        
        $data = [
            'tax' => $request->tax, 
            'withholding_tax' => $request->withholding_tax,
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
            'whatsapp_enabled' => $request->has('whatsapp_enabled'),
            'whatsapp_api_url' => $request->whatsapp_api_url,
            'whatsapp_instance_id' => $request->whatsapp_instance_id,
            'whatsapp_access_token' => $request->whatsapp_access_token,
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

    public function whatsappStore(Request $request)
    {
        $request->validate([
            'whatsapp_api_url' => 'nullable|url|max:255',
            'whatsapp_instance_id' => 'nullable|string|max:255',
            'whatsapp_access_token' => 'nullable|string|max:255',
        ]);

        $settings = \App\Models\BusinessSetting::firstOrCreate(
            ['user_id' => auth()->id()],
            ['tax' => 0, 'discount' => 0]
        );

        $settings->update([
            'whatsapp_enabled' => $request->has('whatsapp_enabled'),
            'whatsapp_api_url' => $request->whatsapp_api_url,
            'whatsapp_instance_id' => $request->whatsapp_instance_id,
            'whatsapp_access_token' => $request->whatsapp_access_token,
        ]);

        return redirect()->back()->with('whatsapp_success', 'WhatsApp configuration updated successfully.');
    }

    public function testWhatsApp(Request $request)
    {
        $settings = \App\Models\BusinessSetting::where('user_id', auth()->id())->first();
        $user = auth()->user();

        if (!$settings || !$settings->whatsapp_enabled || !$settings->whatsapp_api_url || !$settings->whatsapp_access_token) {
            return redirect()->back()->with('whatsapp_error', 'Please configure and enable WhatsApp settings first.');
        }

        if (!$user->phone) {
            return redirect()->back()->with('whatsapp_error', 'Your profile does not have a phone number set. Please add a phone number to your profile first.');
        }

        $message = "This is a test message from MediPos.";
        $phone = $user->phone;

        try {
            $apiUrl = rtrim($settings->whatsapp_api_url, '/');
            
            // Handle Ultramsg specifically
            if (str_contains(strtolower($apiUrl), 'ultramsg.com')) {
                // If they pasted the base url without /messages/chat, append it
                if (!str_ends_with($apiUrl, '/messages/chat')) {
                    $apiUrl = $apiUrl . '/messages/chat';
                }
                
                $response = \Illuminate\Support\Facades\Http::post($apiUrl, [
                    'token' => $settings->whatsapp_access_token,
                    'to' => $phone,
                    'body' => $message,
                ]);
            } else {
                // Handle Evolution API (Default fallback)
                // Evolution API format: POST /message/sendText/{instance_id}
                if (!str_contains($apiUrl, '/message/sendText/')) {
                    $apiUrl = $apiUrl . '/message/sendText/' . $settings->whatsapp_instance_id;
                }
                
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'apikey' => $settings->whatsapp_access_token,
                ])->post($apiUrl, [
                    'number' => $phone,
                    'options' => [
                        'delay' => 1200,
                        'presence' => 'composing'
                    ],
                    'textMessage' => [
                        'text' => $message
                    ]
                ]);
            }

            if ($response->successful()) {
                return redirect()->back()->with('whatsapp_success', 'Test message sent successfully to ' . $phone);
            } else {
                return redirect()->back()->with('whatsapp_error', 'Failed to send message: ' . $response->body());
            }

        } catch (\Exception $e) {
            return redirect()->back()->with('whatsapp_error', 'Error sending message: ' . $e->getMessage());
        }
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
