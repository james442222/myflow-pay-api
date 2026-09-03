<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\PaymentLink;

class PaymentLinkPolicy
{
    public function view(Client $client, PaymentLink $link): bool
    {
        return $client->id === $link->client_id;
    }

    public function update(Client $client, PaymentLink $link): bool
    {
        return $client->id === $link->client_id;
    }

    public function delete(Client $client, PaymentLink $link): bool
    {
        return $client->id === $link->client_id;
    }
}
