<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id', 'title', 'description', 'amount', 'currency', 'product_type', 'reference', 'slug', 'url', 'clicks', 'is_active', 'image_path', 'digital_file_path', 'support_contact'
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute()
    {
        if (!$this->image_path) {
            return null;
        }

        // If it's already a full URL, return it
        if (filter_var($this->image_path, FILTER_VALIDATE_URL)) {
            return $this->image_path;
        }

        $disk = config('filesystems.disks.r2.key') ? 'r2' : 'public';
        return \Illuminate\Support\Facades\Storage::disk($disk)->url($this->image_path);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'payment_link_id');
    }
}
