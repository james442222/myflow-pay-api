<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'payment_link_id' => $this->payment_link_id,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'montant' => (float) $this->montant,
            'currency' => $this->currency,
            'commission' => (float) $this->commission,
            'numero_telephone' => $this->numero_telephone,
            'reference' => $this->reference,
            'memo' => $this->memo,
            'statut' => $this->statut,
            'motif_echec' => $this->motif_echec,
            'created_at' => $this->created_at,
            'payment_link' => PaymentLinkResource::make($this->whenLoaded('paymentLink')),
        ];
    }
}
