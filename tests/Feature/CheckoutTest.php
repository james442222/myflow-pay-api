<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Client;
use App\Models\Payment;
use App\Models\PaymentLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.shwary.merchant_id', 'test-merchant');
        config()->set('services.shwary.merchant_key', 'test-key');
        config()->set('services.shwary.webhook_secret', 'test-webhook-secret');
    }

    public function test_a_payer_can_resolve_an_active_link_without_seeing_merchant_internals(): void
    {
        $link = PaymentLink::factory()->create();

        $response = $this->getJson("/api/payment-links/resolve/{$link->slug}")->assertOk();

        $response->assertJsonPath('data.slug', $link->slug);
        $this->assertArrayNotHasKey('client_id', $response->json('data'));
        $this->assertSame(1, $link->fresh()->clicks);
    }

    public function test_a_suspended_link_cannot_be_resolved(): void
    {
        $link = PaymentLink::factory()->create(['is_active' => false]);

        $this->getJson("/api/payment-links/resolve/{$link->slug}")->assertForbidden();
    }

    public function test_a_payment_uses_the_price_and_merchant_of_its_link(): void
    {
        Http::fake([
            '*' => Http::response(['id' => 'txn_1', 'status' => 'pending']),
        ]);

        $link = PaymentLink::factory()->create(['amount' => 5000]);

        $response = $this->postJson('/api/payments', [
            'payment_link_id' => $link->id,
            'montant' => 5000,
            'numero_telephone' => '+243812345678',
        ])->assertCreated();

        $payment = Payment::firstOrFail();

        $this->assertSame($link->client_id, $payment->client_id);
        $this->assertSame('txn_1', $payment->provider_id);
        $this->assertSame(PaymentStatus::Pending, $payment->statut);
        $this->assertSame(175.0, (float) $payment->commission);
        $this->assertNull($response->json('data.client_id'));
    }

    public function test_a_payer_cannot_undercut_the_price_of_a_fixed_link(): void
    {
        Http::fake();

        $link = PaymentLink::factory()->create(['amount' => 5000]);

        $this->postJson('/api/payments', [
            'payment_link_id' => $link->id,
            'montant' => 100,
            'numero_telephone' => '+243812345678',
        ])->assertStatus(422)->assertJsonValidationErrors('montant');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_customer_info_requires_the_payment_reference(): void
    {
        $payment = Payment::factory()->create();

        $this->putJson("/api/payments/{$payment->id}/customer-info", [
            'reference' => 'PAY-GUESSED',
            'customer_name' => 'Attacker',
        ])->assertForbidden();

        $this->putJson("/api/payments/{$payment->id}/customer-info", [
            'reference' => $payment->reference,
            'customer_name' => 'Real Payer',
        ])->assertOk();

        $this->assertSame('Real Payer', $payment->fresh()->customer_name);
    }

    public function test_a_digital_product_is_only_served_after_a_confirmed_payment(): void
    {
        $link = PaymentLink::factory()->digital()->create();

        $pending = Payment::factory()->create([
            'client_id' => $link->client_id,
            'payment_link_id' => $link->id,
        ]);

        $this->getJson("/api/payment-links/download/{$link->slug}?reference={$pending->reference}")
            ->assertForbidden();

        $this->getJson("/api/payment-links/download/{$link->slug}")->assertForbidden();
    }

    public function test_a_payment_from_another_link_does_not_unlock_a_download(): void
    {
        $link = PaymentLink::factory()->digital()->create();
        $other = Payment::factory()->succeeded()->create([
            'client_id' => Client::factory(),
            'payment_link_id' => PaymentLink::factory()->create()->id,
        ]);

        $this->getJson("/api/payment-links/download/{$link->slug}?reference={$other->reference}")
            ->assertForbidden();
    }
}
