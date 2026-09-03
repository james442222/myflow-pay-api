<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentSynchronizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Provider callbacks. A webhook is treated purely as a signal that something
 * changed: the outcome itself is always re-fetched from the provider before
 * anything is written, so a forged payload cannot mark a payment as paid.
 */
class WebhookController extends Controller
{
    public function shwary(Request $request, PaymentSynchronizer $synchronizer): JsonResponse
    {
        $this->assertAuthentic($request);

        $payment = $this->resolvePayment($request);

        if (! $payment) {
            // 200 so the provider does not retry a callback we cannot match.
            Log::warning('Received a webhook for an unknown payment', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Paiement introuvable.']);
        }

        $synchronizer->sync($payment);

        return response()->json(['message' => 'Notification traitée.']);
    }

    private function assertAuthentic(Request $request): void
    {
        $secret = (string) config('services.shwary.webhook_secret');

        if ($secret === '') {
            return;
        }

        $provided = (string) ($request->header('x-webhook-secret') ?? $request->query('token', ''));

        if (! hash_equals($secret, $provided)) {
            Log::warning('Rejected webhook with an invalid secret', ['ip' => $request->ip()]);

            abort(401, 'Non autorisé.');
        }
    }

    private function resolvePayment(Request $request): ?Payment
    {
        $providerId = $request->input('id', $request->input('transactionId'));
        $reference = $request->input('referenceId', $request->input('reference'));

        if (! $providerId && ! $reference) {
            return null;
        }

        return Payment::query()
            ->where(function ($query) use ($providerId, $reference): void {
                $query->when($providerId, fn ($q) => $q->orWhere('provider_id', $providerId))
                    ->when($reference, fn ($q) => $q->orWhere('reference', $reference));
            })
            ->first();
    }
}
