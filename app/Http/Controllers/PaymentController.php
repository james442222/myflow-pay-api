<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\PaymentSynchronizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentSynchronizer $synchronizer) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $payments = $request->user()->payments()
            ->with('paymentLink')
            ->latest()
            ->paginate(25);

        $payments->getCollection()
            ->where('statut', PaymentStatus::Pending)
            ->take(10)
            ->each(fn (Payment $payment) => $this->synchronizer->sync($payment));

        return PaymentResource::collection($payments);
    }

    public function show(Payment $payment): PaymentResource
    {
        $this->authorize('view', $payment);

        $this->synchronizer->sync($payment);

        return PaymentResource::make($payment->fresh());
    }

    /**
     * Per-currency volume and commission for the authenticated merchant.
     */
    public function stats(Request $request): JsonResponse
    {
        $succeeded = $request->user()->payments()->where('statut', PaymentStatus::Succeeded);

        $totals = (clone $succeeded)
            ->selectRaw('currency, SUM(montant) as volume, SUM(commission) as commissions, COUNT(*) as count')
            ->groupBy('currency')
            ->get()
            ->keyBy('currency')
            ->map(fn ($row) => [
                'volume' => (float) $row->volume,
                'commissions' => (float) $row->commissions,
                'count' => (int) $row->count,
            ]);

        return response()->json([
            'by_currency' => $totals,
            'total_transactions' => $request->user()->payments()->count(),
        ]);
    }
}
