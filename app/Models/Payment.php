<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'payment_link_id',
        'customer_name',
        'customer_email',
        'montant',
        'currency',
        'commission',
        'numero_telephone',
        'reference',
        'memo',
        'provider_id',
        'statut',
        'motif_echec',
    ];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:2',
            'commission' => 'decimal:2',
            'statut' => PaymentStatus::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function paymentLink(): BelongsTo
    {
        return $this->belongsTo(PaymentLink::class);
    }

    public function isPending(): bool
    {
        return $this->statut === PaymentStatus::Pending;
    }

    public function isSucceeded(): bool
    {
        return $this->statut === PaymentStatus::Succeeded;
    }
}
