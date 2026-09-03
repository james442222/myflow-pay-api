<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.shwary.merchant_id', 'test-merchant');
        config()->set('services.shwary.webhook_secret', 'test-webhook-secret');
    }

    public function test_the_webhook_rejects_a_wrong_secret(): void
    {
        $this->postJson('/api/webhooks/shwary', ['id' => 'txn_1'], ['x-webhook-secret' => 'nope'])
            ->assertUnauthorized();
    }

    public function test_the_webhook_body_cannot_mark_a_payment_as_paid(): void
    {
        Http::fake([
            '*' => Http::response(['id' => 'txn_1', 'status' => 'pending']),
        ]);

        $payment = Payment::factory()->create(['provider_id' => 'txn_1']);

        $this->postJson(
            '/api/webhooks/shwary',
            ['id' => 'txn_1', 'status' => 'completed'],
            ['x-webhook-secret' => 'test-webhook-secret'],
        )->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->statut);
    }

    public function test_a_payment_confirmed_by_the_provider_is_marked_as_paid(): void
    {
        $payment = Payment::factory()->create(['provider_id' => 'txn_2', 'montant' => 5000]);

        Http::fake([
            '*' => Http::response(['id' => 'txn_2', 'status' => 'completed', 'amount' => 5000]),
        ]);

        $this->postJson(
            '/api/webhooks/shwary',
            ['id' => 'txn_2'],
            ['x-webhook-secret' => 'test-webhook-secret'],
        )->assertOk();

        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->statut);
    }

    public function test_a_provider_amount_mismatch_fails_the_payment(): void
    {
        $payment = Payment::factory()->create(['provider_id' => 'txn_3', 'montant' => 5000]);

        Http::fake([
            '*' => Http::response(['id' => 'txn_3', 'status' => 'completed', 'amount' => 50]),
        ]);

        $this->postJson(
            '/api/webhooks/shwary',
            ['id' => 'txn_3'],
            ['x-webhook-secret' => 'test-webhook-secret'],
        )->assertOk();

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->statut);
    }
}
