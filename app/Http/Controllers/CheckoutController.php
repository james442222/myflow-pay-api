<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\UpdateCustomerInfoRequest;
use App\Http\Resources\PublicPaymentLinkResource;
use App\Http\Resources\PublicPaymentResource;
use App\Models\Payment;
use App\Models\PaymentLink;
use App\Services\PaymentSynchronizer;
use App\Services\ShwaryService;
use App\Services\VisitTracker;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Endpoints backing the hosted checkout page. They are public by design, so
 * every one of them is scoped by something the payer cannot guess: the link
 * slug, or the payment reference handed back when the payment was created.
 */
class CheckoutController extends Controller
{
    public function __construct(
        private readonly ShwaryService $shwary,
        private readonly PaymentSynchronizer $synchronizer,
    ) {}

    public function resolve(Request $request, string $slug, VisitTracker $tracker): PublicPaymentLinkResource|JsonResponse
    {
        $link = PaymentLink::with('client')->where('slug', $slug)->firstOrFail();

        if (! $link->is_active) {
            return response()->json(['message' => 'Ce lien de paiement est actuellement suspendu.'], 403);
        }

        $link->increment('clicks');
        $tracker->record($link, $request);

        return PublicPaymentLinkResource::make($link);
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $merchant = $request->merchant();
        $currency = $request->currency();
        $amount = (float) $request->input('montant');

        $payment = Payment::create([
            'client_id' => $merchant->id,
            'payment_link_id' => $request->link()?->id,
            'customer_name' => $request->input('customer_name'),
            'customer_email' => $request->input('customer_email'),
            'montant' => $amount,
            'currency' => $currency,
            'commission' => round($amount * (float) config('myflowpay.commission_rate'), 2),
            'numero_telephone' => $request->string('numero_telephone')->value(),
            'memo' => $request->input('memo'),
            'reference' => 'PAY-'.Str::upper(Str::random(12)),
            'statut' => PaymentStatus::Pending,
        ]);

        $transaction = $this->shwary->initiatePayment(
            countryCode: $this->countryCode($payment->numero_telephone),
            amount: $amount,
            phoneNumber: $payment->numero_telephone,
            currency: $currency,
            reference: $payment->reference,
            callbackUrl: $this->callbackUrl(),
        );

        if ($transaction === null) {
            $payment->update([
                'statut' => PaymentStatus::Failed,
                'motif_echec' => "Le service de paiement n'a pas pu être contacté.",
            ]);

            return response()->json([
                'message' => "Le paiement n'a pas pu être initié. Veuillez réessayer.",
                'payment' => PublicPaymentResource::make($payment->fresh()),
            ], 502);
        }

        if (isset($transaction['id'])) {
            $payment->update(['provider_id' => $transaction['id']]);
        }

        return PublicPaymentResource::make($payment->fresh())->response()->setStatusCode(201);
    }

    /**
     * Poll a payment. The reference acts as the bearer secret for the payer.
     */
    public function status(Request $request, Payment $payment): PublicPaymentResource
    {
        $this->assertReferenceMatches($request->query('reference'), $payment);

        $this->synchronizer->sync($payment);

        return PublicPaymentResource::make($payment->fresh());
    }

    public function updateCustomerInfo(UpdateCustomerInfoRequest $request, Payment $payment): PublicPaymentResource
    {
        $this->assertReferenceMatches($request->string('reference')->value(), $payment);

        $payment->update($request->safe()->except('reference'));

        return PublicPaymentResource::make($payment->fresh());
    }

    /**
     * Streams a digital product only to a payer holding the reference of a
     * confirmed payment for that very link.
     */
    public function download(Request $request, string $slug): StreamedResponse|JsonResponse
    {
        $link = PaymentLink::where('slug', $slug)->firstOrFail();

        $payment = Payment::where('reference', (string) $request->query('reference'))
            ->where('payment_link_id', $link->id)
            ->first();

        if (! $link->grantsDownloadTo($payment)) {
            return response()->json(['message' => 'Paiement non vérifié.'], 403);
        }

        if (! $link->digital_file_path) {
            return response()->json(['message' => 'Ce lien ne contient pas de fichier numérique.'], 404);
        }

        return Storage::disk(Uploads::digitalDisk())->download($link->digital_file_path);
    }

    private function assertReferenceMatches(?string $reference, Payment $payment): void
    {
        if (! $reference || ! hash_equals($payment->reference, $reference)) {
            Log::warning('Rejected checkout request with a mismatched reference', [
                'payment_id' => $payment->id,
                'ip' => request()->ip(),
            ]);

            abort(403, 'Accès refusé.');
        }
    }

    private function countryCode(string $phone): string
    {
        return match (true) {
            str_starts_with($phone, '+254') => 'KE',
            str_starts_with($phone, '+256') => 'UG',
            str_starts_with($phone, '+250') => 'RW',
            default => 'DRC',
        };
    }

    private function callbackUrl(): ?string
    {
        $secret = config('services.shwary.webhook_secret');

        if (! $secret) {
            return null;
        }

        return route('webhooks.shwary', ['token' => $secret]);
    }
}
