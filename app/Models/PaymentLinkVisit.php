<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentLinkVisit extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_link_id',
        'ip_address',
        'country_code',
        'country_name',
        'device_type',
        'browser',
        'os'
    ];

    public function paymentLink()
    {
        return $this->belongsTo(PaymentLink::class);
    }
}
