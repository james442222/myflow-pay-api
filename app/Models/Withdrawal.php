<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id', 'amount', 'currency', 'phone_number', 'status', 'reference', 'motif_echec'
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
