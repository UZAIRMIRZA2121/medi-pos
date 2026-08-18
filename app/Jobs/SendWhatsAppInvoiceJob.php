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

        // Generate PDF
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('sales.invoice_pdf', ['sale' => $this->sale]);
        $pdfContent = $pdf->output();
        
        // Base64 Encode
        $base64Pdf = base64_encode($pdfContent);
        $fileName = 'Invoice_' . $this->sale->invoice_number . '.pdf';

        // Send via WhatsApp
        try {
            $apiUrl = rtrim($this->settings->whatsapp_api_url, '/');
            
            // Handle Ultramsg
            if (str_contains(strtolower($apiUrl), 'ultramsg.com')) {
                // Remove /messages/chat if it exists
                $apiUrl = str_replace('/messages/chat', '', $apiUrl);
                if (!str_ends_with($apiUrl, '/messages/document')) {
                    $apiUrl = $apiUrl . '/messages/document';
                }
                
                $response = Http::post($apiUrl, [
                    'token' => $this->settings->whatsapp_access_token,
                    'to' => $phone,
                    'filename' => $fileName,
                    'document' => $base64Pdf,
                ]);
            } else {
                // Handle Evolution API
                // Remove /message/sendText/ if it exists
                $apiUrl = preg_replace('/\/message\/sendText\/[^\/]+$/', '', $apiUrl);
                if (!str_contains($apiUrl, '/message/sendMedia/')) {
                    $apiUrl = $apiUrl . '/message/sendMedia/' . $this->settings->whatsapp_instance_id;
                }
                
                // Evolution requires the base64 string to have the data URI scheme sometimes, but usually raw base64 is fine for 'media' depending on the version. 
                // Let's prepend the data URI just to be safe as per Evolution docs.
                $base64DataUri = 'data:application/pdf;base64,' . $base64Pdf;

                $response = Http::withHeaders([
                    'apikey' => $this->settings->whatsapp_access_token,
                ])->post($apiUrl, [
                    'number' => $phone,
                    'options' => [
                        'delay' => 1200,
                        'presence' => 'composing'
                    ],
                    'mediaMessage' => [
                        'mediatype' => 'document',
                        'caption' => 'Thank you for your purchase! Here is your invoice.',
                        'fileName' => $fileName,
                        'media' => $base64Pdf // Evolution API v1 accepts raw base64 or URL, v2 accepts base64
                    ]
                ]);
            }

            if ($response->successful()) {
                $this->settings->increment('whatsapp_message_count');
                Log::info("WhatsApp PDF invoice {$this->sale->invoice_number} successfully sent to {$phone}.");
            } else {
                Log::error("Failed to send WhatsApp PDF invoice {$this->sale->invoice_number} to {$phone}. Response: " . $response->body());
            }

        } catch (\Exception $e) {
            Log::error("Exception: Failed to send WhatsApp invoice {$this->sale->invoice_number} to {$phone}. Error: " . $e->getMessage());
        }
    }
}
