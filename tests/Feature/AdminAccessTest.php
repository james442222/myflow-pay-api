<?php

namespace Tests\Feature;

use App\Enums\ClientStatus;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_reach_the_back_office(): void
    {
        $this->getJson('/api/admin/overview')->assertUnauthorized();
    }

    public function test_a_merchant_cannot_reach_the_back_office(): void
    {
        Sanctum::actingAs(Client::factory()->create());

        $this->getJson('/api/admin/overview')->assertForbidden();
        $this->getJson('/api/admin/clients')->assertForbidden();
        $this->getJson('/api/admin/transactions')->assertForbidden();
    }

    public function test_an_admin_can_read_the_overview(): void
    {
        Sanctum::actingAs(Client::factory()->admin()->create());

        $this->getJson('/api/admin/overview')
            ->assertOk()
            ->assertJsonStructure(['metrics' => ['by_currency', 'active_partners', 'success_rate']]);
    }

    public function test_an_admin_may_only_change_the_account_status(): void
    {
        Sanctum::actingAs(Client::factory()->admin()->create());
        $merchant = Client::factory()->create();

        $this->patchJson("/api/admin/clients/{$merchant->id}/status", [
            'statut' => 'inactif',
            'role' => 'admin',
        ])->assertOk();

        $merchant->refresh();

        $this->assertSame(ClientStatus::Inactive, $merchant->statut);
        $this->assertFalse($merchant->isAdmin());
    }
}
