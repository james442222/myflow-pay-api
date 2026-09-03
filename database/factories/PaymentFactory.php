<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Client;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 1000, 50000);

        return [
            'client_id' => Client::factory(),
            'montant' => $amount,
            'currency' => 'CDF',
            'commission' => round($amount * 0.035, 2),
            'numero_telephone' => '+243'.fake()->numerify('#########'),
            'reference' => 'PAY-'.Str::upper(Str::random(12)),
            'statut' => PaymentStatus::Pending,
        ];
    }

    public function succeeded(): static
    {
        return $this->state(fn () => ['statut' => PaymentStatus::Succeeded]);
    }

    public function failed(): static
    {
        return $this->state(fn () => ['statut' => PaymentStatus::Failed]);
    }
}
