<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\PaymentLink;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentLink>
 */
class PaymentLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = 'chk_'.Str::lower(Str::random(10));

        return [
            'client_id' => Client::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'amount' => 5000,
            'currency' => 'CDF',
            'product_type' => 'service',
            'reference' => 'LNK-'.Str::upper(Str::random(8)),
            'slug' => $slug,
            'url' => 'http://localhost:3000/l/'.$slug,
            'clicks' => 0,
            'is_active' => true,
        ];
    }

    public function openAmount(): static
    {
        return $this->state(fn () => ['amount' => null, 'product_type' => 'donation']);
    }

    public function digital(string $path = 'digital_products/ebook.pdf'): static
    {
        return $this->state(fn () => ['product_type' => 'numerique', 'digital_file_path' => $path]);
    }
}
