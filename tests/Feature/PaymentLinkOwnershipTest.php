<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\PaymentLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentLinkOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_merchant_only_lists_their_own_links(): void
    {
        $merchant = Client::factory()->create();
        PaymentLink::factory()->count(2)->for($merchant, 'client')->create();
        PaymentLink::factory()->count(3)->create();

        Sanctum::actingAs($merchant);

        $this->getJson('/api/payment-links')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_a_merchant_cannot_read_or_edit_another_merchants_link(): void
    {
        $link = PaymentLink::factory()->create();

        Sanctum::actingAs(Client::factory()->create());

        $this->getJson("/api/payment-links/{$link->id}")->assertForbidden();
        $this->putJson("/api/payment-links/{$link->id}", ['title' => 'Hijacked'])->assertForbidden();
        $this->deleteJson("/api/payment-links/{$link->id}")->assertForbidden();
        $this->getJson("/api/payment-links/{$link->id}/transactions")->assertForbidden();
    }

    public function test_a_created_link_belongs_to_the_authenticated_merchant(): void
    {
        $merchant = Client::factory()->create();
        Sanctum::actingAs($merchant);

        $response = $this->postJson('/api/payment-links', [
            'title' => 'Consultation',
            'amount' => 15000,
            'product_type' => 'service',
            'client_id' => Client::factory()->create()->id,
        ])->assertCreated();

        $this->assertSame($merchant->id, $response->json('data.client_id'));
    }
}
