<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * Get global platform statistics.
     */
    public function overview(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Total payments volume per currency
        $volumes = Payment::where('statut', 'succes')
            ->selectRaw('currency, sum(montant) as total')
            ->groupBy('currency')
            ->get()
            ->pluck('total', 'currency');
        
        // Calculated revenue per currency (e.g., 2% flat fee)
        $revenues = Payment::where('statut', 'succes')
            ->selectRaw('currency, sum(montant) * 0.02 as total')
            ->groupBy('currency')
            ->get()
            ->pluck('total', 'currency');

        // Active partners
        $activePartnersCount = Client::where('statut', 'actif')->count();

        // Success index (percentage of successful payments vs total)
        $totalPaymentsCount = Payment::count();
        $successfulPaymentsCount = Payment::where('statut', 'succes')->count();
        $successIndex = $totalPaymentsCount > 0 
            ? round(($successfulPaymentsCount / $totalPaymentsCount) * 100, 1) 
            : 0;

        // Top 5 partners by successful payment volume
        $topPartners = Client::select([
                'clients.id',
                'clients.nom',
                'clients.entreprise',
                'clients.email',
                'clients.statut',
                DB::raw('GROUP_CONCAT(DISTINCT payments.currency) as currencies') // Get all currencies for the client
            ])
            ->join('payments', 'clients.id', '=', 'payments.client_id')
            ->where('payments.statut', 'succes')
            ->selectRaw('SUM(payments.montant) as total_volume')
            ->groupBy('clients.id', 'clients.nom', 'clients.entreprise', 'clients.email', 'clients.statut')
            ->orderByDesc('total_volume')
            ->limit(5)
            ->get()
            ->map(function ($client) {
                // For top partners, we might have multiple currencies. 
                // For simplicity in the top list, we'll show the group sum for their primary currency 
                // OR just the first currency found.
                $primaryCurrency = explode(',', $client->currencies)[0] ?? 'CDF';
                return [
                    'id' => $client->id,
                    'nom' => $client->nom,
                    'entreprise' => $client->entreprise ?? 'N/A',
                    'email' => $client->email,
                    'vol' => number_format($client->total_volume, 0, '.', ',') . ' ' . $primaryCurrency,
                    'com' => number_format($client->total_volume * 0.02, 0, '.', ',') . ' ' . $primaryCurrency,
                    'status' => ucfirst($client->statut),
                ];
            });

        return response()->json([
            'metrics' => [
                'total_volume' => $volumes,
                'revenue' => $revenues,
                'active_partners' => $activePartnersCount,
                'success_index' => $successIndex
            ],
            'top_partners' => $topPartners
        ]);
    }

    /**
     * Get all clients with details and their individual stats.
     */
    public function clients(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $clients = Client::select([
                'clients.*',
            ])
            ->leftJoin('payments', function ($join) {
                $join->on('clients.id', '=', 'payments.client_id')
                     ->where('payments.statut', '=', 'succes');
            })
            ->selectRaw('COALESCE(SUM(payments.montant), 0) as total_volume')
            ->selectRaw('MIN(clients.created_at) as partner_since')
            ->selectRaw('GROUP_CONCAT(DISTINCT payments.currency) as currencies') // Get all currencies for the client
            ->groupBy('clients.id')
            ->orderByDesc('total_volume')
            ->get()
            ->map(function ($client) {
                $primaryCurrency = explode(',', $client->currencies)[0] ?? 'CDF';
                return [
                    'id' => $client->id,
                    'name' => $client->nom,
                    'email' => $client->email,
                    'phone' => $client->telephone,
                    'enterprise' => $client->entreprise ?? $client->nom,
                    'status' => $client->statut,
                    'totalVol' => number_format($client->total_volume, 0, '.', ',') . ' ' . $primaryCurrency,
                    'raw_volume' => $client->total_volume,
                    'date' => \Carbon\Carbon::parse($client->partner_since)->format('d M Y')
                ];
            });

        return response()->json($clients);
    }

    /**
     * Toggle client status (actif / inactif).
     */
    public function toggleClientStatus(Request $request, $id)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $client = Client::findOrFail($id);
        
        // Cannot suspend self if admin is playing around (failsafe)
        if ($client->id === $request->user()->id) {
            return response()->json(['message' => 'Cannot suspend your own admin account.'], 400);
        }

        $client->statut = $client->statut === 'actif' ? 'inactif' : 'actif';
        $client->save();

        return response()->json([
            'message' => "Client est maintenant {$client->statut}",
            'status' => $client->statut
        ]);
    }

    /**
     * Get all platform transactions.
     */
    public function transactions(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $payments = Payment::with('client')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get()
            ->map(function ($payment) {
                $entreprise = $payment->client ? ($payment->client->entreprise ?? $payment->client->nom) : 'Inconnu';
                return [
                    'id' => $payment->id,
                    'reference' => $payment->reference ?? 'N/A',
                    'merchant_name' => $entreprise,
                    'customer_name' => $payment->customer_name ?? 'N/A',
                    'customer_phone' => $payment->numero_telephone ?? 'N/A',
                    'amount' => number_format($payment->montant, 0, '.', ',') . ' ' . ($payment->currency ?? 'CDF'),
                    'raw_amount' => $payment->montant,
                    'commission' => number_format($payment->montant * 0.02, 0, '.', ',') . ' ' . ($payment->currency ?? 'CDF'),
                    'status' => $payment->statut,
                    'date' => $payment->created_at->format('d M Y, H:i')
                ];
            });

        return response()->json($payments);
    }
}
