<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Client;
use App\Services\ShwaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    protected $shwaryService;

    public function __construct(ShwaryService $shwaryService)
    {
        $this->shwaryService = $shwaryService;
    }

    public function index(Request $request)
    {
        $clientId = $request->query('client_id');
        $query = Payment::with(['client', 'paymentLink']);
        
        if ($clientId) {
            $query->where('client_id', $clientId);
        }

        $payments = $query->latest()->get();
        
        // Background sync for pending payments in the list (limited to top 10 for performance)
        foreach ($payments->where('statut', 'en_attente')->take(10) as $payment) {
            $this->syncPaymentStatus($payment);
        }

        return response()->json($payments);
    }

    private function getCountryCode($phone)
    {
        if (str_starts_with($phone, '+243')) return 'DRC';
        if (str_starts_with($phone, '+254')) return 'KE';
        if (str_starts_with($phone, '+256')) return 'UG';
        return 'DRC'; // Default to CD for now
    }

    private function syncPaymentStatus(Payment $payment)
    {
        if ($payment->statut === 'en_attente' && $payment->provider_id) {
            $countryCode = $this->getCountryCode($payment->numero_telephone);
            $shwaryStatus = $this->shwaryService->checkPaymentStatus($countryCode, $payment->provider_id);

            if ($shwaryStatus && isset($shwaryStatus['status'])) {
                $newStatus = strtolower($shwaryStatus['status']);
                $providerAmount = $shwaryStatus['amount'] ?? null;
                
                Log::info("Security Sync for Payment #{$payment->id}: Shwary status [{$newStatus}], Amount [{$providerAmount}]");
                
                $updateData = [];
                if (in_array($newStatus, ['completed', 'success', 'confirmed', 'done'])) {
                    // VERIFICATION DE SECURITE : Le montant doit correspondre
                    $localExpected = (float)$payment->montant;
                    $gatewayReceived = (float)$providerAmount;

                    if ($providerAmount !== null && $gatewayReceived != $localExpected) {
                        Log::critical("FRAUD ALERT: Amount mismatch on Payment #{$payment->id}!", [
                            'expected_converted' => $localExpected,
                            'received' => $gatewayReceived,
                            'original_montant' => $payment->montant
                        ]);
                        $updateData['statut'] = 'echec';
                        $updateData['motif_echec'] = "Tentative de fraude : divergence de montant.";
                    } else {
                        $updateData['statut'] = 'succes';
                    }
                } elseif (in_array($newStatus, ['failed', 'rejected', 'cancelled', 'error', 'declined'])) {
                    $updateData['statut'] = 'echec';
                    $updateData['motif_echec'] = $shwaryStatus['failureReason'] ?? 'La transaction a échoué.';
                }

                if (!empty($updateData)) {
                    $payment->update($updateData);
                    return true;
                }
            }
        }
        return false;
    }

    public function store(Request $request)
    {
        $payLinkId = $request->input('payment_link_id');

        // ===== SECURITY: Resolve link and enforce ownership =====
        $link = null;
        if ($payLinkId) {
            $link = \App\Models\PaymentLink::find($payLinkId);
            if (!$link) {
                return response()->json(['message' => 'Lien de paiement invalide.'], 422);
            }

            // SECURITY FIX #2: Always derive client_id from the payment link, never trust frontend
            $request->merge(['client_id' => $link->client_id]);

            // SECURITY FIX #1: If link has a fixed price, enforce it server-side
            if ($link->amount && (float)$request->input('montant') !== (float)$link->amount) {
                Log::warning("FRAUD ATTEMPT: Amount mismatch on link #{$payLinkId}", [
                    'expected' => $link->amount,
                    'received' => $request->input('montant'),
                    'ip' => $request->ip(),
                ]);
                return response()->json(['message' => 'Montant invalide pour ce lien de paiement.'], 422);
            }
        }
        // ===== END SECURITY =====

        // Determine the currency to set appropriate minimum amount
        $currencyRaw = $link ? ($link->currency ?? 'CDF') : 'CDF';
        if (!$link && $request->input('client_id')) {
            $client = \App\Models\Client::find($request->input('client_id'));
            $currencyRaw = $client ? ($client->currency ?? 'CDF') : 'CDF';
        }

        $currency = strtoupper(trim($currencyRaw));
        $minAmount = ($currency === 'USD') ? 0.1 : 100;
        Log::info("Validation Payment: Devise={$currency}, MinAmount={$minAmount}");

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'payment_link_id' => 'nullable|exists:payment_links,id',
            'montant' => 'required|numeric|min:' . $minAmount,
            'numero_telephone' => 'required|string',
            'reference' => 'nullable|string',
            'memo' => 'nullable|string|max:500',
        ]);

        $commissionGlobal = 0.035; // 3.5% commission
        $validated['commission'] = round($validated['montant'] * $commissionGlobal, 2);
        $validated['reference'] = $validated['reference'] ?? 'PAY-' . strtoupper(Str::random(10));
        $validated['statut'] = 'en_attente';
        $validated['currency'] = $currency;

        $payment = \App\Models\Payment::create($validated);

        // Initiate Shwary Payment
        $countryCode = $this->getCountryCode($validated['numero_telephone']);
        $callbackUrl = env('APP_URL') . '/api/webhooks/shwary';

        $shwaryResponse = $this->shwaryService->initiatePayment(
            $countryCode,
            $validated['montant'],
            $validated['numero_telephone'],
            $currency,
            $payment->reference,
            $callbackUrl
        );

        if (isset($shwaryResponse['error'])) {
            $payment->update(['statut' => 'echec', 'motif_echec' => $shwaryResponse['message']]);
            return response()->json([
                'error' => true,
                'message' => $shwaryResponse['message'],
                'payment' => $payment
            ], 400);
        }

        if (isset($shwaryResponse['id'])) {
            $payment->update(['provider_id' => $shwaryResponse['id']]);
            Log::info('Shwary Transaction Initiated', ['id' => $shwaryResponse['id'], 'ref' => $payment->reference]);
        }

        return response()->json($payment, 201);
    }

    public function updateCustomerInfo(Request $request, $id)
    {
        $payment = Payment::findOrFail($id);

        // SECURITY FIX #4: Only allow update on successful payments; prevent unsolicited info injection
        if (!in_array($payment->statut, ['succes', 'en_attente'])) {
            return response()->json(['message' => 'Action non autorisée sur ce paiement.'], 403);
        }

        // Verify the phone number matches the one used in the payment (anti-hijacking)
        $providedPhone = preg_replace('/[^0-9+]/', '', $request->input('numero_telephone', ''));
        $paymentPhone = preg_replace('/[^0-9+]/', '', $payment->numero_telephone ?? '');
        if ($providedPhone && $paymentPhone && !str_contains($paymentPhone, substr($providedPhone, -8))) {
            Log::warning("FRAUD ATTEMPT: Phone mismatch on updateCustomerInfo for Payment #{$id}", [
                'payment_phone' => $paymentPhone,
                'provided_phone' => $providedPhone,
                'ip' => $request->ip(),
            ]);
            return response()->json(['message' => 'Numéro de téléphone non reconnu pour ce paiement.'], 403);
        }
        
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'numero_telephone' => 'nullable|string',
        ]);

        $payment->update($validated);
        
        return response()->json([
            'message' => 'Informations client mises à jour.',
            'payment' => $payment
        ]);
    }

    public function show($id)
    {
        $payment = Payment::findOrFail($id);
        $this->syncPaymentStatus($payment);
        return response()->json($payment);
    }

    public function stats(Request $request)
    {
        $clientId = $request->query('client_id');
        
        $volumeQuery = Payment::where('statut', 'succes');
        $commissionQuery = Payment::where('statut', 'succes');
        
        if ($clientId) {
            $volumeQuery->where('client_id', $clientId);
            $commissionQuery->where('client_id', $clientId);
        }

        $volumes = $volumeQuery->selectRaw('currency, sum(montant) as total')
            ->groupBy('currency')
            ->get()
            ->pluck('total', 'currency');

        $commissions = $commissionQuery->selectRaw('currency, sum(commission) as total')
            ->groupBy('currency')
            ->get()
            ->pluck('total', 'currency');
        
        // For backward compatibility (return first currency or 0)
        $legacyVolume = $volumes->first() ?? 0;
        $legacyCommissions = $commissions->first() ?? 0;

        $topClientsQuery = Payment::with('client')
            ->selectRaw('client_id, sum(montant) as total_montant')
            ->groupBy('client_id')
            ->orderByDesc('total_montant')
            ->take(5);
            
        if ($clientId) {
            // If filtering by client, "top clients" doesn't make much sense, 
            // but we'll return the specific client's total.
            $topClientsQuery->where('client_id', $clientId);
        }

        $topClients = $topClientsQuery->get();
            
        return response()->json([
            'volume' => (float)$legacyVolume,
            'commissions' => (float)$legacyCommissions,
            'volumes' => $volumes,
            'commissions_breakdown' => $commissions,
            'top_clients' => $topClients
        ]);
    }

    public function webhook(Request $request)
    {
        // SECURITE MAXIMALE : On ne fait pas confiance au contenu du webhook.
        // On l'utilise uniquement comme un signal pour aller vérifier nous-mêmes auprès de Shwary.
        Log::info('Shwary Webhook received - Triggering Verify-Before-Commit');

        $shwaryId = $request->input('id');
        $referenceId = $request->input('referenceId'); 

        $payment = Payment::where('provider_id', $shwaryId)
            ->orWhere('reference', $referenceId)
            ->first();
        
        if (!$payment) {
             Log::warning('Payment not found for webhook signal', ['ref' => $referenceId, 'id' => $shwaryId]);
             return response()->json(['message' => 'Signal ignored - Payment not found'], 200); 
        }

        if ($payment->statut !== 'en_attente') {
            return response()->json(['message' => 'Outcome already finalized'], 200);
        }

        // Action de vérification directe (No-Trust Policy)
        $this->syncPaymentStatus($payment);

        return response()->json(['message' => 'Verification triggered'], 200);
    }
}
