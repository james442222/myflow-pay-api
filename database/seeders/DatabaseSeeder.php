<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Models\Client;
use App\Models\Payment;
use App\Models\PaymentLink;
use Illuminate\Database\Seeder;

/**
 * Local development data only. Credentials come from the environment so no
 * password is ever committed, and nothing is seeded in production.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Seeding is disabled in production.');

            return;
        }

        $admin = Client::firstOrCreate(
            ['email' => env('SEED_ADMIN_EMAIL', 'admin@myflowpay.test')],
            Client::factory()->admin()->raw([
                'email' => env('SEED_ADMIN_EMAIL', 'admin@myflowpay.test'),
                'nom' => 'MyFlowPay Admin',
            ]),
        );

        if ($password = env('SEED_ADMIN_PASSWORD')) {
            $admin->update(['password' => $password]);
        }

        $merchant = Client::factory()->create([
            'email' => 'merchant@myflowpay.test',
            'nom' => 'Boutique Démo',
        ]);

        PaymentLink::factory()
            ->count(3)
            ->for($merchant, 'client')
            ->create()
            ->each(function (PaymentLink $link) use ($merchant): void {
                Payment::factory()->count(4)->create([
                    'client_id' => $merchant->id,
                    'payment_link_id' => $link->id,
                    'montant' => $link->amount,
                    'currency' => $link->currency,
                    'statut' => PaymentStatus::Succeeded,
                ]);
            });
    }
}
