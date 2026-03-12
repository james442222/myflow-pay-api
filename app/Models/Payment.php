<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id', 'payment_link_id', 'customer_name', 'montant', 'currency', 'numero_telephone', 'reference', 'provider_id', 'statut', 'motif_echec', 'commission', 'memo'
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function paymentLink()
    {
        return $this->belongsTo(PaymentLink::class, 'payment_link_id');
    }
}
