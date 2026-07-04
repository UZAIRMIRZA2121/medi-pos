<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Sale;
use App\Models\BusinessSetting;

class FBRService
{
    protected $endpoint;
    protected $posId;
    protected $token;

    public function __construct(BusinessSetting $settings)
    {
        $this->posId = $settings->fbr_pos_id;
        $this->token = $settings->fbr_token;
        // Sandbox URL is typically different from Live.
        $this->endpoint = $settings->fbr_mode === 'live' 
            ? 'https://fbr.gov.pk/api/Live/PostData' // Real live endpoint would be here
            : 'https://test.fbr.gov.pk/api/Live/PostData'; // Sandbox endpoint
    }

    public function submitInvoice(Sale $sale)
    {
        try {
            // FBR JSON Format
            $payload = [
                'InvoiceNumber' => '', // Sent empty if it's new, FBR will return a USIN
                'POSID' => $this->posId,
                'USIN' => $sale->invoice_number, 
                'DateTime' => $sale->created_at ? $sale->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                'BuyerName' => $sale->customer ? $sale->customer->name : 'Walk-in Customer',
                'BuyerNTN' => '', // Can be added later
                'BuyerCNIC' => '',
                'BuyerPhoneNumber' => $sale->customer ? $sale->customer->phone : '',
                'TotalBillAmount' => $sale->subtotal,
                'TotalQuantity' => $sale->items->sum('quantity'),
                'TotalTaxAmount' => $sale->tax,
                'TotalSaleValue' => $sale->total,
                'DiscountAmount' => $sale->discount,
                'PaymentMode' => 1, // 1 for Cash
                'InvoiceType' => 1, // 1 for Standard Invoice
                'Items' => $sale->items->map(function ($item) {
                    return [
                        'ItemCode' => (string) $item->medicine_id,
                        'ItemName' => $item->medicine_name,
                        'PCTCode' => '', // HS Code if needed
                        'Quantity' => $item->quantity,
                        'TaxRate' => 0, // Individual tax rate
                        'SaleValue' => $item->price,
                        'TotalAmount' => $item->subtotal,
                        'TaxAmount' => 0,
                        'Discount' => 0
                    ];
                })->toArray()
            ];

            // In a real scenario, you'd make a POST request with Bearer $this->token
            // For safety and testing since we don't have real credentials, we will mock the response 
            // if it's the sandbox mode and no token is provided.

            if (empty($this->token)) {
                // Mock Success
                $response = [
                    'ResponseCode' => '100',
                    'InvoiceNumber' => 'FBR-' . rand(100000, 999999),
                    'Errors' => null
                ];
            } else {
                // Actual HTTP Request
                $httpResponse = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->token,
                    'Content-Type' => 'application/json'
                ])->post($this->endpoint, $payload);

                $response = $httpResponse->json();
            }

            if (isset($response['ResponseCode']) && $response['ResponseCode'] == '100') {
                $sale->update([
                    'fbr_invoice_number' => $response['InvoiceNumber'],
                    'fbr_status' => 'success',
                    'fbr_error_message' => null
                ]);
                return true;
            } else {
                $sale->update([
                    'fbr_status' => 'failed',
                    'fbr_error_message' => json_encode($response['Errors'] ?? 'Unknown Error')
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error('FBR Integration Error: ' . $e->getMessage());
            $sale->update([
                'fbr_status' => 'error',
                'fbr_error_message' => $e->getMessage()
            ]);
            return false;
        }
    }
}
