<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShwaryService
{
    protected $merchantId;
    protected $merchantKey;
    protected $baseUrl;
    protected $isSandbox;

    public function __construct()
    {
        $this->merchantId = env('SHWARY_MERCHANT_ID');
        $this->merchantKey = env('SHWARY_MERCHANT_KEY');
        $this->baseUrl = env('SHWARY_BASE_URL', 'https://api.shwary.com/api/v1/merchants');
        $this->isSandbox = env('SHWARY_MODE') === 'sandbox';
    }

    /**
     * Initiate a payment request.
     */
    public function initiatePayment($countryCode, $amount, $phoneNumber, $currency = 'CDF', $reference = null, $callbackUrl = null)
    {
        $endpoint = $this->isSandbox 
            ? "{$this->baseUrl}/payment/sandbox/{$countryCode}"
            : "{$this->baseUrl}/payment/{$countryCode}";

        $payload = [
            'amount' => $amount,
            'clientPhoneNumber' => $phoneNumber,
            'currency' => $currency,
        ];

        if ($reference) {
            $payload['referenceId'] = $reference;
        }

        if ($callbackUrl) {
            $payload['callbackUrl'] = $callbackUrl;
        }

        try {
            Log::info("Shwary API Attempt", ['endpoint' => $endpoint, 'payload' => $payload]);
            $response = Http::withHeaders([
                'x-merchant-id' => $this->merchantId,
                'x-merchant-key' => $this->merchantKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post($endpoint, $payload);

            if ($response->successful()) {
                Log::info("Shwary Payment Initiated: " . $response->body());
                return $response->json();
            }

            Log::error('Shwary Payment Initiation Error', [
                'status' => $response->status(),
                'body' => $response->body(),
                'payload' => $payload
            ]);

            return [
                'error' => true,
                'message' => $response->json()['message'] ?? 'Erreur lors de l\'initiation du paiement.',
                'status' => $response->status()
            ];

        } catch (\Exception $e) {
            Log::error('Shwary Service Exception: ' . $e->getMessage());
            return [
                'error' => true,
                'message' => 'Erreur de connexion au service de paiement.'
            ];
        }
    }

    /**
     * Get transaction details by ID.
     */
    public function getTransaction($transactionId)
    {
        $endpoint = "{$this->baseUrl}/transactions/{$transactionId}";

        try {
            $response = Http::withHeaders([
                'x-merchant-id' => $this->merchantId,
                'x-merchant-key' => $this->merchantKey,
                'Accept' => 'application/json',
            ])->get($endpoint);

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Shwary Transaction Retrieval Exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Check payment status using the transaction detail endpoint.
     */
    public function checkPaymentStatus($countryCode, $transactionId)
    {
        // On utilise l'endpoint /transactions/{id} qui est plus robuste pour la recherche par ID Shwary
        $endpoint = "{$this->baseUrl}/transactions/{$transactionId}";

        try {
            $response = Http::withHeaders([
                'x-merchant-id' => $this->merchantId,
                'x-merchant-key' => $this->merchantKey,
                'Accept' => 'application/json',
            ])->get($endpoint);

            if ($response->successful()) {
                Log::info("Shwary status check for {$transactionId} successful: " . $response->body());
                return $response->json();
            }

            Log::warning("Shwary status check error for {$transactionId}", [
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
                'endpoint' => $endpoint
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Shwary Status Check Exception: ' . $e->getMessage());
            return null;
        }
    }
}
