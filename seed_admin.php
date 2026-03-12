<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$client = \App\Models\Client::where('email', 'admin@myflowpay.app')->first();
if (!$client) {
    $client = \App\Models\Client::create([
        'nom' => 'Administrateur',
        'email' => 'admin@myflowpay.app',
        'telephone' => '000000000',
        'password' => \Hash::make('admin123'),
        'cle_api' => \Str::uuid(),
        'statut' => 'actif'
    ]);
}
$client->role = 'admin';
$client->save();
echo "Admin seeded successfully.\n";
