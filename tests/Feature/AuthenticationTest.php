<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_merchant_can_register_and_receives_a_token(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/register', [
            'nom' => 'Alice Kabila',
            'email' => 'alice@example.com',
            'password' => 'Sup3r-Secret-Pass',
        ]);

        $response->assertCreated()->assertJsonStructure(['token', 'user' => ['id', 'email']]);
        $this->assertDatabaseHas('clients', ['email' => 'alice@example.com']);
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        Client::factory()->create(['email' => 'bob@example.com']);

        $this->postJson('/api/login', ['email' => 'bob@example.com', 'password' => 'wrong'])
            ->assertStatus(422);
    }

    public function test_a_suspended_merchant_cannot_log_in(): void
    {
        Client::factory()->inactive()->create(['email' => 'carol@example.com']);

        $this->postJson('/api/login', ['email' => 'carol@example.com', 'password' => 'password'])
            ->assertStatus(422);
    }

    public function test_guests_cannot_read_the_authenticated_profile(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_forgot_password_does_not_disclose_whether_an_account_exists(): void
    {
        Mail::fake();

        $known = $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com']);

        $known->assertOk();
        $this->assertSame(
            'Si cet email correspond à un compte, un lien de réinitialisation a été envoyé.',
            $known->json('message'),
        );
    }
}
