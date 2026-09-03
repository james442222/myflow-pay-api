<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClientStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ClientResource;
use App\Http\Resources\PaymentResource;
use App\Models\Client;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Back-office endpoints. The whole group sits behind auth:sanctum + admin, so
 * the role is read from the authenticated record, never from the request.
 */
class AdminController extends Controller
{
    public function overview(): JsonResponse
    {
        $succeeded = Payment::query()->where('statut', PaymentStatus::Succeeded);

        $volumes = (clone $succeeded)
            ->selectRaw('currency, SUM(montant) as volume, SUM(commission) as commissions')
            ->groupBy('currency')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->currency => [
                'volume' => (float) $row->volume,
                'commissions' => (float) $row->commissions,
            ]]);

        $total = Payment::count();
        $successful = (clone $succeeded)->count();

        return response()->json([
            'metrics' => [
                'by_currency' => $volumes,
                'active_partners' => Client::where('statut', ClientStatus::Active)->count(),
                'total_partners' => Client::count(),
                'total_transactions' => $total,
                'success_rate' => $total > 0 ? round(($successful / $total) * 100, 1) : 0.0,
            ],
            'top_partners' => Client::query()
                ->withSum(['payments' => fn ($query) => $query->where('statut', PaymentStatus::Succeeded)], 'montant')
                ->orderByDesc('payments_sum_montant')
                ->limit(5)
                ->get()
                ->map(fn (Client $client) => [
                    'id' => $client->id,
                    'nom' => $client->nom,
                    'entreprise' => $client->entreprise,
                    'email' => $client->email,
                    'currency' => $client->currency,
                    'volume' => (float) ($client->payments_sum_montant ?? 0),
                    'statut' => $client->statut,
                ]),
        ]);
    }

    public function clients(Request $request): AnonymousResourceCollection
    {
        $clients = Client::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search').'%';
                $query->where(fn ($q) => $q->where('nom', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('entreprise', 'like', $search));
            })
            ->when($request->filled('statut'), fn ($query) => $query->where('statut', $request->string('statut')))
            ->latest()
            ->paginate(25);

        return ClientResource::collection($clients);
    }

    public function transactions(Request $request): AnonymousResourceCollection
    {
        $payments = Payment::query()
            ->with('paymentLink')
            ->when($request->filled('statut'), fn ($query) => $query->where('statut', $request->string('statut')))
            ->when($request->filled('client_id'), fn ($query) => $query->where('client_id', $request->integer('client_id')))
            ->latest()
            ->paginate(25);

        return PaymentResource::collection($payments);
    }

    /**
     * Only the account status may be changed here: an allow-list prevents the
     * back office from rewriting arbitrary merchant columns.
     */
    public function updateClientStatus(Request $request, Client $client): ClientResource
    {
        $validated = $request->validate([
            'statut' => ['required', Rule::enum(ClientStatus::class)],
        ]);

        $client->update($validated);

        return ClientResource::make($client->fresh());
    }
}
