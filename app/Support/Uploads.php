<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Resolves the disks used for merchant uploads. Cloudflare R2 is preferred when
 * credentials are configured, otherwise the local disks are used.
 */
class Uploads
{
    public static function publicDisk(): string
    {
        return self::hasR2() ? 'r2' : config('myflowpay.disks.public');
    }

    /**
     * Digital products are never served from a public disk.
     */
    public static function digitalDisk(): string
    {
        return self::hasR2() ? 'r2' : config('myflowpay.disks.digital');
    }

    public static function deleteIfExists(string $disk, ?string $path): void
    {
        if ($path && ! filter_var($path, FILTER_VALIDATE_URL)) {
            Storage::disk($disk)->delete($path);
        }
    }

    private static function hasR2(): bool
    {
        return (bool) config('filesystems.disks.r2.key');
    }
}
