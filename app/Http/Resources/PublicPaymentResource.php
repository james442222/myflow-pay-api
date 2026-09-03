<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What the hosted checkout page is allowed to see about a payment.
 *
 * @mixin Payment
 */
class PublicPaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'montant' => (float) $this->montant,
            'currency' => $this->currency,
            'statut' => $this->statut,
            'motif_echec' => $this->motif_echec,
            'created_at' => $this->created_at,
        ];
    }
}
