<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SonicPesaService
{
    private string $apiKey;
    private string $baseUrl = 'https://api.sonicpesa.com/api/v1/payment';

    public function __construct()
    {
        $this->apiKey = config('services.sonic_pesa.api_key');
    }

    /**
     * Create a payment order
     */
    public function createOrder(
        string $buyerPhone,
        string $buyerName,
        string $buyerEmail,
        float $amount,
        string $currency = 'TZS'
    ): array {
        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/create_order", [
                'buyer_email' => $buyerEmail,
                'buyer_name' => $buyerName,
                'buyer_phone' => $buyerPhone,
                'amount' => (int) $amount,
                'currency' => $currency,
                'link_url' => null,
            ]);

            if (!$response->successful()) {
                throw new \Exception('Failed to create payment order: ' . $response->body());
            }

            return $response->json();
        } catch (\Exception $e) {
            \Log::error('SonicPesa create order error', [
                'error' => $e->getMessage(),
                'phone' => $buyerPhone,
            ]);

            throw $e;
        }
    }

    /**
     * Check payment order status
     */
    public function checkOrderStatus(string $orderId): array
    {
        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/order_status", [
                'order_id' => $orderId,
            ]);

            if (!$response->successful()) {
                throw new \Exception('Failed to check order status: ' . $response->body());
            }

            return $response->json();
        } catch (\Exception $e) {
            \Log::error('SonicPesa check status error', [
                'error' => $e->getMessage(),
                'order_id' => $orderId,
            ]);

            throw $e;
        }
    }
}
