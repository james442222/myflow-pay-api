<?php

namespace App\Http\Resources;

use App\Models\PaymentLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PaymentLink
 */
class PaymentLinkResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'title' => $this->title,
            'description' => $this->description,
            'amount' => $this->amount === null ? null : (float) $this->amount,
            'currency' => $this->currency,
            'product_type' => $this->product_type,
            'image_url' => $this->image_url,
            'has_digital_file' => $this->digital_file_path !== null,
            'support_contact' => $this->support_contact,
            'reference' => $this->reference,
            'slug' => $this->slug,
            'url' => $this->url,
            'clicks' => $this->clicks,
            'is_active' => $this->is_active,
            'payments_count' => $this->whenCounted('payments'),
            'payments_sum_montant' => $this->when(
                $this->payments_sum_montant !== null,
                fn () => (float) $this->payments_sum_montant,
            ),
            'created_at' => $this->created_at,
        ];
    }
}
