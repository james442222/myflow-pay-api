<?php

namespace App\Http\Resources;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Client
 */
class ClientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'email' => $this->email,
            'telephone' => $this->telephone,
            'entreprise' => $this->entreprise,
            'avatar_url' => $this->avatar_url,
            'role' => $this->role,
            'statut' => $this->statut,
            'country' => $this->country,
            'currency' => $this->currency,
            'discovery_source' => $this->discovery_source,
            'is_email_verified' => $this->email_verified_at !== null,
            'created_at' => $this->created_at,
            // The API key is only exposed to the merchant it belongs to.
            'cle_api' => $this->when(
                $request->user()?->id === $this->id,
                fn () => $this->getAttributes()['cle_api'] ?? null,
            ),
        ];
    }
}
