<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Support\Uploads;
use Database\Factories\PaymentLinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class PaymentLink extends Model
{
    /** @use HasFactory<PaymentLinkFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'title',
        'description',
        'amount',
        'currency',
        'product_type',
        'reference',
        'slug',
        'url',
        'is_active',
        'image_path',
        'digital_file_path',
        'support_contact',
    ];

    protected $hidden = [
        'digital_file_path',
    ];

    protected $appends = [
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(PaymentLinkVisit::class);
    }

    public function hasFixedAmount(): bool
    {
        return $this->amount !== null && (float) $this->amount > 0;
    }

    /**
     * A payer may download the digital product only once their own payment for
     * this link has been confirmed.
     */
    public function grantsDownloadTo(?Payment $payment): bool
    {
        return $payment !== null
            && $payment->payment_link_id === $this->id
            && $payment->statut === PaymentStatus::Succeeded;
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path || filter_var($this->image_path, FILTER_VALIDATE_URL)) {
            return $this->image_path;
        }

        return Storage::disk(Uploads::publicDisk())->url($this->image_path);
    }
}
