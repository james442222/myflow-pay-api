<?php

namespace Database\Factories;

use App\Enums\WithdrawalStatus;
use App\Models\Client;
use App\Models\Withdrawal;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Withdrawal>
 */
class WithdrawalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'amount' => fake()->randomFloat(2, 1000, 20000),
            'currency' => 'CDF',
            'phone_number' => '+243'.fake()->numerify('#########'),
            'status' => WithdrawalStatus::Pending,
            'reference' => 'WTH-'.Str::upper(Str::random(10)),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => WithdrawalStatus::Completed]);
    }
}
