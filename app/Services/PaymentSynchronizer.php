<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;

/**
 * Reconciles a pending payment with the provider. Webhooks only act as a
 * signal to run this; the outcome always comes from Shwary itself.
 */
class PaymentSynchronizer
{
    public function __construct(private readonly ShwaryService $shwary) {}

    public function sync(Payment $payment): bool
    {
        if (! $payment->isPending() || ! $payment->provider_id || ! $this->shwary->isConfigured()) {
            return false;
        }

        $transaction = $this->shwary->getTransaction($payment->provider_id);

        if (! $transaction || ! isset($transaction['status'])) {
            return false;
        }

        $status = PaymentStatus::fromProviderStatus((string) $transaction['status']);

        if ($status === null) {
            return false;
        }

        if ($status === PaymentStatus::Succeeded && ! $this->amountMatches($payment, $transaction)) {
            Log::critical('Amount mismatch between payment and provider transaction', [
                'payment_id' => $payment->id,
                'expected' => (float) $payment->montant,
                'received' => (float) ($transaction['amount'] ?? 0),
            ]);

            $payment->update([
                'statut' => PaymentStatus::Failed,
                'motif_echec' => 'Divergence de montant avec le fournisseur de paiement.',
            ]);

            return true;
        }

        $payment->update([
            'statut' => $status,
            'motif_echec' => $status === PaymentStatus::Failed
                ? ($transaction['failureReason'] ?? 'La transaction a échoué.')
                : null,
        ]);

        return true;
    }

    /**
     * @param  array<string, mixed>  $transaction
     */
    private function amountMatches(Payment $payment, array $transaction): bool
    {
        if (! isset($transaction['amount'])) {
            return true;
        }

        return abs((float) $transaction['amount'] - (float) $payment->montant) < 0.01;
    }
}
