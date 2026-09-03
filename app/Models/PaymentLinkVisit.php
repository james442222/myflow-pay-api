<?php

namespace App\Models;

use Database\Factories\PaymentLinkVisitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentLinkVisit extends Model
{
    /** @use HasFactory<PaymentLinkVisitFactory> */
    use HasFactory;

    protected $fillable = [
        'payment_link_id',
        'ip_address',
        'country_code',
        'country_name',
        'device_type',
        'browser',
        'os',
    ];

    public function paymentLink(): BelongsTo
    {
        return $this->belongsTo(PaymentLink::class);
    }
}
