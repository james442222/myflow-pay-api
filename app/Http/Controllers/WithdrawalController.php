<?php

namespace App\Http\Controllers;

use App\Enums\WithdrawalStatus;
use App\Http\Requests\Withdrawal\StoreWithdrawalRequest;
use App\Http\Resources\WithdrawalResource;
use App\Services\BalanceCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WithdrawalController extends Controller
{
    public function __construct(private readonly BalanceCalculator $balances) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return WithdrawalResource::collection(
            $request->user()->withdrawals()->latest()->paginate(25)
        );
    }

    public function balance(Request $request): JsonResponse
    {
        return response()->json(['balances' => $this->balances->forClient($request->user())]);
    }

    public function store(StoreWithdrawalRequest $request): JsonResponse
    {
        $client = $request->user();
        $currency = Str::upper($request->string('currency')->value());
        $amount = (float) $request->input('amount');

        // Serialised against the merchant row so two concurrent requests cannot
        // both pass the balance check and overdraw the account.
        $withdrawal = DB::transaction(function () use ($request, $client, $currency, $amount) {
            $client->newQuery()->whereKey($client->id)->lockForUpdate()->first();

            if ($amount > $this->balances->availableFor($client, $currency)) {
                return null;
            }

            return $client->withdrawals()->create([
                'amount' => $amount,
                'currency' => $currency,
                'phone_number' => $request->string('phone_number')->value(),
                'status' => WithdrawalStatus::Pending,
                'reference' => 'WTH-'.Str::upper(Str::random(10)),
            ]);
        });

        if ($withdrawal === null) {
            return response()->json(['message' => "Solde insuffisant en {$currency} pour ce retrait."], 422);
        }

        return WithdrawalResource::make($withdrawal)->response()->setStatusCode(201);
    }
}
