<?php

namespace App\Http\Resources;

use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Withdrawal
 */
class WithdrawalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'phone_number' => $this->phone_number,
            'status' => $this->status,
            'reference' => $this->reference,
            'motif_echec' => $this->motif_echec,
            'created_at' => $this->created_at,
        ];
    }
}
