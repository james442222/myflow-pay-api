<?php

namespace Database\Factories;

use App\Enums\ClientRole;
use App\Enums\ClientStatus;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'telephone' => '+243'.fake()->numerify('#########'),
            'entreprise' => fake()->company(),
            'password' => Hash::make('password'),
            'cle_api' => (string) Str::uuid(),
            'statut' => ClientStatus::Active,
            'role' => ClientRole::Merchant,
            'country' => 'CD',
            'currency' => 'CDF',
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => ClientRole::Admin]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['statut' => ClientStatus::Inactive]);
    }
}
