<?php

namespace App\Http\Resources;

use App\Models\PaymentLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The public checkout payload: merchant identity and product details only.
 *
 * @mixin PaymentLink
 */
class PublicPaymentLinkResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'amount' => $this->amount === null ? null : (float) $this->amount,
            'currency' => $this->currency,
            'product_type' => $this->product_type,
            'image_url' => $this->image_url,
            'has_digital_file' => $this->digital_file_path !== null,
            'support_contact' => $this->support_contact,
            'slug' => $this->slug,
            'merchant' => [
                'nom' => $this->client->nom,
                'entreprise' => $this->client->entreprise,
                'avatar_url' => $this->client->avatar_url,
            ],
        ];
    }
}
