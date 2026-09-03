<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\Payment;

class PaymentPolicy
{
    public function view(Client $client, Payment $payment): bool
    {
        return $client->id === $payment->client_id;
    }
}
