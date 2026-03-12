<?php

use App\Models\Client;
use App\Models\Payment;

// Ensure Client exists
$client = Client::where('email', 'marc@exemple.cd')->first();
if (!$client) {
    $client = new Client();
    $client->nom = 'Marc Dupont';
    $client->email = 'marc@exemple.cd';
    $client->telephone = '+243810000000';
    $client->entreprise = 'Marc Tech LLC';
    $client->cle_api = 'sk_live_' . bin2hex(random_bytes(16));
    $client->statut = 'actif';
    $client->save();
    echo "Client créé avec succès\n";
}

// Add Payments
Payment::create([
    'client_id' => $client->id,
    'montant' => 25000,
    'commission' => 25000 * 0.035,
    'numero_telephone' => '+243812345678',
    'reference' => 'PAY-MVP-001',
    'statut' => 'succes'
]);

Payment::create([
    'client_id' => $client->id,
    'montant' => 15000,
    'commission' => 15000 * 0.035,
    'numero_telephone' => '+243819998888',
    'reference' => 'PAY-MVP-002',
    'statut' => 'en_attente'
]);

Payment::create([
    'client_id' => $client->id,
    'montant' => 5000,
    'commission' => 5000 * 0.035,
    'numero_telephone' => '+243811112222',
    'reference' => 'PAY-MVP-003',
    'statut' => 'echec'
]);

echo "Paiements de test insérés avec succès\n";
