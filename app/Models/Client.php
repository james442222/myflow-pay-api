<?php

namespace App\Models;

use App\Enums\ClientRole;
use App\Enums\ClientStatus;
use App\Support\Uploads;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class Client extends Authenticatable
{
    /** @use HasFactory<ClientFactory> */
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'nom',
        'email',
        'telephone',
        'entreprise',
        'password',
        'role',
        'statut',
        'country',
        'currency',
        'discovery_source',
        'avatar_url',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'cle_api',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => ClientRole::class,
            'statut' => ClientStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Client $client): void {
            $client->cle_api ??= (string) Str::uuid();
        });
    }

    public function paymentLinks(): HasMany
    {
        return $this->hasMany(PaymentLink::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function connectionLogs(): HasMany
    {
        return $this->hasMany(ConnectionLog::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === ClientRole::Admin;
    }

    public function isActive(): bool
    {
        return $this->statut === ClientStatus::Active;
    }

    public function regenerateApiKey(): string
    {
        $this->forceFill(['cle_api' => (string) Str::uuid()])->save();

        return $this->cle_api;
    }

    public function getAvatarUrlAttribute(?string $value): ?string
    {
        if (! $value || filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        return Storage::disk(Uploads::publicDisk())->url($value);
    }
}
