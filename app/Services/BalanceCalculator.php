<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Client;
use App\Models\Payment;
use App\Models\Withdrawal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Merchant balances are held per currency: payments and withdrawals are never
 * converted, so a balance in one currency can never fund a payout in another.
 */
class BalanceCalculator
{
    /**
     * @return Collection<string, array{earned: float, withdrawn: float, pending: float, available: float}>
     */
    public function forClient(Client $client): Collection
    {
        $earned = $this->sumByCurrency(
            Payment::query()->where('client_id', $client->id)->where('statut', PaymentStatus::Succeeded),
            'montant'
        );

        $withdrawn = $this->sumByCurrency(
            Withdrawal::query()->where('client_id', $client->id)->where('status', WithdrawalStatus::Completed),
            'amount'
        );

        $pending = $this->sumByCurrency(
            Withdrawal::query()->where('client_id', $client->id)->where('status', WithdrawalStatus::Pending),
            'amount'
        );

        $currencies = $earned->keys()
            ->merge($withdrawn->keys())
            ->merge($pending->keys())
            ->unique()
            ->values();

        if ($currencies->isEmpty()) {
            $currencies = collect([$client->currency ?? 'CDF']);
        }

        return $currencies->mapWithKeys(function (string $currency) use ($earned, $withdrawn, $pending) {
            $earnedTotal = (float) $earned->get($currency, 0);
            $withdrawnTotal = (float) $withdrawn->get($currency, 0);
            $pendingTotal = (float) $pending->get($currency, 0);

            return [$currency => [
                'earned' => $earnedTotal,
                'withdrawn' => $withdrawnTotal,
                'pending' => $pendingTotal,
                'available' => round($earnedTotal - $withdrawnTotal - $pendingTotal, 2),
            ]];
        });
    }

    public function availableFor(Client $client, string $currency): float
    {
        return (float) ($this->forClient($client)->get($currency)['available'] ?? 0.0);
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return Collection<string, float>
     */
    private function sumByCurrency($query, string $column): Collection
    {
        return $query->selectRaw("currency, SUM({$column}) as total")
            ->groupBy('currency')
            ->pluck('total', 'currency')
            ->map(static fn ($total) => (float) $total);
    }
}
