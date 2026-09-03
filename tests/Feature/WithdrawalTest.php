<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_balances_are_reported_per_currency(): void
    {
        $merchant = Client::factory()->create();
        Payment::factory()->succeeded()->count(2)->create(['client_id' => $merchant->id, 'montant' => 1000, 'currency' => 'CDF']);
        Payment::factory()->succeeded()->create(['client_id' => $merchant->id, 'montant' => 40, 'currency' => 'USD']);
        Payment::factory()->create(['client_id' => $merchant->id, 'montant' => 9999, 'currency' => 'CDF']);

        Sanctum::actingAs($merchant);

        $response = $this->getJson('/api/withdrawals/balance')->assertOk();

        $this->assertSame(2000.0, (float) $response->json('balances.CDF.available'));
        $this->assertSame(40.0, (float) $response->json('balances.USD.available'));
    }

    public function test_a_merchant_cannot_withdraw_more_than_their_balance_in_that_currency(): void
    {
        $merchant = Client::factory()->create();
        Payment::factory()->succeeded()->create(['client_id' => $merchant->id, 'montant' => 1000, 'currency' => 'CDF']);

        Sanctum::actingAs($merchant);

        $this->postJson('/api/withdrawals', [
            'amount' => 900,
            'currency' => 'USD',
            'phone_number' => '+243812345678',
            'password' => 'password',
        ])->assertStatus(422);

        $this->postJson('/api/withdrawals', [
            'amount' => 900,
            'currency' => 'CDF',
            'phone_number' => '+243812345678',
            'password' => 'password',
        ])->assertCreated();
    }

    public function test_a_withdrawal_requires_the_account_password(): void
    {
        $merchant = Client::factory()->create();
        Payment::factory()->succeeded()->create(['client_id' => $merchant->id, 'montant' => 5000, 'currency' => 'CDF']);

        Sanctum::actingAs($merchant);

        $this->postJson('/api/withdrawals', [
            'amount' => 100,
            'currency' => 'CDF',
            'phone_number' => '+243812345678',
            'password' => 'not-my-password',
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }
}
