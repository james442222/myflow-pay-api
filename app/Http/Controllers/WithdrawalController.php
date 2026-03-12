<?php

namespace App\Http\Controllers;

use App\Models\Withdrawal;
use App\Models\Client;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class WithdrawalController extends Controller
{
    public function index(Request $request)
    {
        $clientId = $request->query('client_id');
        if (!$clientId) return response()->json(['message' => 'Client ID requis'], 400);

        $withdrawals = Withdrawal::where('client_id', $clientId)
            ->orderByDesc('created_at')
            ->get();
            
        return response()->json($withdrawals);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'amount' => 'required|numeric|min:100', // Lowered min for USD testing
            'currency' => 'required|string|max:3',
            'phone_number' => 'required|string',
            'password' => 'required|string',
        ]);

        $client = Client::findOrFail($validated['client_id']);

        // 1. Verify Password
        if (!Hash::check($validated['password'], $client->password)) {
            return response()->json(['message' => 'Mot de passe incorrect.'], 403);
        }

        // 2. Calculate Balance
        // 2. Calculate Balance for specific currency
        $currency = $validated['currency'];
        
        $totalEarned = Payment::where('client_id', $client->id)
            ->where('statut', 'succes')
            ->where('currency', $currency)
            ->sum('montant') ?? 0;
            
        $totalWithdrawn = Withdrawal::where('client_id', $client->id)
            ->where('status', 'completed')
            ->where('currency', $currency)
            ->sum('amount') ?? 0;
            
        $pendingWithdrawn = Withdrawal::where('client_id', $client->id)
            ->where('status', 'pending')
            ->where('currency', $currency)
            ->sum('amount') ?? 0;
            
        $availableBalance = $totalEarned - $totalWithdrawn - $pendingWithdrawn;

        if ($validated['amount'] > $availableBalance) {
            return response()->json(['message' => "Solde insuffisant en {$currency} pour ce retrait."], 400);
        }

        // 3. Create Withdrawal
        $withdrawal = Withdrawal::create([
            'client_id' => $client->id,
            'amount' => $validated['amount'],
            'currency' => $validated['currency'],
            'phone_number' => $validated['phone_number'],
            'status' => 'pending',
            'reference' => 'WTH-' . strtoupper(Str::random(10)),
        ]);

        return response()->json($withdrawal, 201);
    }

    public function balance(Request $request)
    {
        $clientId = $request->query('client_id');
        if (!$clientId) return response()->json(['message' => 'Client ID requis'], 400);

        $earnings = Payment::where('client_id', $clientId)
            ->where('statut', 'succes')
            ->selectRaw('currency, sum(montant) as total')
            ->groupBy('currency')
            ->get()
            ->pluck('total', 'currency');
            
        $withdrawals = Withdrawal::where('client_id', $clientId)
            ->where('status', 'completed')
            ->selectRaw('currency, sum(amount) as total')
            ->groupBy('currency')
            ->get()
            ->pluck('total', 'currency');
            
        $pending = Withdrawal::where('client_id', $clientId)
            ->where('status', 'pending')
            ->selectRaw('currency, sum(amount) as total')
            ->groupBy('currency')
            ->get()
            ->pluck('total', 'currency');

        // Extract unique currencies
        $currencies = array_unique(array_merge(
            $earnings->keys()->toArray(),
            $withdrawals->keys()->toArray(),
            $pending->keys()->toArray()
        ));

        if (empty($currencies)) $currencies = ['CDF'];

        $balances = [];
        foreach ($currencies as $curr) {
            $earn = $earnings[$curr] ?? 0;
            $with = $withdrawals[$curr] ?? 0;
            $pend = $pending[$curr] ?? 0;
            $balances[$curr] = (float)($earn - $with - $pend);
        }
        
        return response()->json([
            'available_balances' => $balances,
            'total_earned' => $earnings,
            'available_balance' => $balances['CDF'] ?? ($balances[array_key_first($balances)] ?? 0), // Legacy support
        ]);
    }
}
