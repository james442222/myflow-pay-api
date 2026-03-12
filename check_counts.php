<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Clients: " . \App\Models\Client::count() . "\n";
echo "Payments: " . \App\Models\Payment::count() . "\n";
$vol = \App\Models\Payment::where('statut', 'succes')->sum('montant');
echo "Volume (succes): " . $vol . "\n";
$activePartners = \App\Models\Client::where('statut', 'actif')->count();
echo "Active Partners: " . $activePartners . "\n";
