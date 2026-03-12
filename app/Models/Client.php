<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class Client extends Model
{
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'nom', 'email', 'telephone', 'entreprise', 'cle_api', 'statut', 'password', 'role', 'country', 'currency', 'discovery_source', 'avatar_url'
    ];

    protected $hidden = [
        'password'
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function getAvatarUrlAttribute($value)
    {
        if (!$value) {
            return null;
        }

        // Check if it's already a full URL
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        $disk = config('filesystems.disks.r2.key') ? 'r2' : 'public';
        return \Illuminate\Support\Facades\Storage::disk($disk)->url($value);
    }
}
