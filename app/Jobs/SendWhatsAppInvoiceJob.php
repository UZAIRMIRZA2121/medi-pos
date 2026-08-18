<?php

namespace App\Jobs;

use App\Models\Sale;
use App\Models\BusinessSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendWhatsAppInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $sale;
    protected $settings;

    /**
     * Create a new job instance.
     */
    public function __construct(Sale $sale, BusinessSetting $settings)
    {
        $this->sale = $sale;
        $this->settings = $settings;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (!$this->settings->whatsapp_enabled || !$this->settings->whatsapp_api_url || !$this->settings->whatsapp_access_token) {
            return; // Not configured
        }

        // Get customer phone
        $phone = null;
        if ($this->sale->customer) {
            $phone = $this->sale->customer->phone;
        }

        if (empty($phone)) {
            Log::info("WhatsApp invoice skipped for sale {$this->sale->invoice_number} because customer has no phone number.");
            return;
        }

        // Build simple text invoice
        $message = "🧾 *INVOICE: " . $this->sale->invoice_number . "*\n";
        $message .= "Date: " . $this->sale->created_at->format('d M, Y h:i A') . "\n";
        if ($this->sale->customer) {
            $message .= "Customer: " . $this->sale->customer->name . "\n";
        }
        $message .= str_repeat("-", 25) . "\n";

        // Add items
        foreach ($this->sale->items as $item) {
            $medName = $item->medicine ? $item->medicine->name : 'Item';
            $message .= "{$item->quantity}x {$medName} @ {$item->price} = {$item->total}\n";
        }

        $message .= str_repeat("-", 25) . "\n";
        $message .= "Subtotal: " . $this->sale->subtotal . "\n";
        if ($this->sale->discount > 0) {
            $message .= "Discount: " . $this->sale->discount . "\n";
        }
        $message .= "*Total: " . $this->sale->total . "*\n";
        $message .= str_repeat("-", 25) . "\n";
        
        // Add Ledger Balance if applicable
        if ($this->sale->customer) {
            // Re-fetch the customer to get the latest balance after the sale
            $customer = $this->sale->customer->fresh();
            $balance = $customer->balance;
            
            if ($balance > 0) {
                $message .= "You will pay: " . $balance . "\n";
                $message .= str_repeat("-", 25) . "\n";
            } elseif ($balance < 0) {
                $message .= "Store will pay: " . abs($balance) . "\n";
                $message .= str_repeat("-", 25) . "\n";
            }
        }

        $message .= "You Well Get Soon**\n";

        // Send via WhatsApp
        try {
            $apiUrl = rtrim($this->settings->whatsapp_api_url, '/');
            
            // Handle Ultramsg
            if (str_contains(strtolower($apiUrl), 'ultramsg.com')) {
                if (!str_ends_with($apiUrl, '/messages/chat')) {
                    $apiUrl = $apiUrl . '/messages/chat';
                }
                
                $response = Http::post($apiUrl, [
                    'token' => $this->settings->whatsapp_access_token,
                    'to' => $phone,
                    'body' => $message,
                ]);
            } else {
                // Handle Evolution API
                if (!str_contains($apiUrl, '/message/sendText/')) {
                    $apiUrl = $apiUrl . '/message/sendText/' . $this->settings->whatsapp_instance_id;
                }
                
                $response = Http::withHeaders([
                    'apikey' => $this->settings->whatsapp_access_token,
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
                Log::info("WhatsApp invoice {$this->sale->invoice_number} successfully sent to {$phone}.");
            } else {
                Log::error("Failed to send WhatsApp invoice {$this->sale->invoice_number} to {$phone}. Response: " . $response->body());
            }

        } catch (\Exception $e) {
            Log::error("Exception: Failed to send WhatsApp invoice {$this->sale->invoice_number} to {$phone}. Error: " . $e->getMessage());
        }
    }
}
