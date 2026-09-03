<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin client for the Shwary mobile-money API.
 */
class ShwaryService
{
    /**
     * Initiate a collection. Returns the decoded provider response, or null
     * when the provider could not be reached or rejected the request.
     *
     * @return array<string, mixed>|null
     */
    public function initiatePayment(
        string $countryCode,
        float $amount,
        string $phoneNumber,
        string $currency,
        string $reference,
        ?string $callbackUrl = null,
    ): ?array {
        $endpoint = $this->isSandbox()
            ? "{$this->baseUrl()}/payment/sandbox/{$countryCode}"
            : "{$this->baseUrl()}/payment/{$countryCode}";

        $payload = array_filter([
            'amount' => $amount,
            'clientPhoneNumber' => $phoneNumber,
            'currency' => $currency,
            'referenceId' => $reference,
            'callbackUrl' => $callbackUrl,
        ], static fn ($value) => $value !== null);

        $response = $this->request()->post($endpoint, $payload);

        if ($response->successful()) {
            return $response->json();
        }

        Log::error('Shwary collection refused', [
            'reference' => $reference,
            'status' => $response->status(),
        ]);

        return null;
    }

    /**
     * Fetch a transaction from the provider. This is the only source of truth
     * for a payment outcome: webhook payloads are never trusted.
     *
     * @return array<string, mixed>|null
     */
    public function getTransaction(string $transactionId): ?array
    {
        $response = $this->request()->get("{$this->baseUrl()}/transactions/{$transactionId}");

        if ($response->successful()) {
            return $response->json();
        }

        Log::warning('Shwary transaction lookup failed', [
            'transaction' => $transactionId,
            'status' => $response->status(),
        ]);

        return null;
    }

    public function isConfigured(): bool
    {
        return (bool) config('services.shwary.merchant_id');
    }

    private function request(): PendingRequest
    {
        return Http::withHeaders([
            'x-merchant-id' => (string) config('services.shwary.merchant_id'),
            'x-merchant-key' => (string) config('services.shwary.merchant_key'),
            'Accept' => 'application/json',
        ])
            ->timeout((int) config('services.shwary.timeout'))
            ->retry(2, 200, throw: false);
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.shwary.base_url'), '/');
    }

    private function isSandbox(): bool
    {
        return (bool) config('services.shwary.sandbox');
    }
}
