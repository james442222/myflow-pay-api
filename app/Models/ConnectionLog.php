<?php

namespace App\Models;

use Database\Factories\ConnectionLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectionLog extends Model
{
    /** @use HasFactory<ConnectionLogFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'ip_address',
        'user_agent',
        'status',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
