<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'en_attente';
    case Succeeded = 'succes';
    case Failed = 'echec';

    /**
     * Map a Shwary transaction status onto a local payment status.
     */
    public static function fromProviderStatus(string $status): ?self
    {
        return match (strtolower($status)) {
            'completed', 'success', 'successful', 'confirmed', 'done' => self::Succeeded,
            'failed', 'rejected', 'cancelled', 'canceled', 'error', 'declined', 'expired' => self::Failed,
            default => null,
        };
    }
}
