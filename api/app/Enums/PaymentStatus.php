<?php

namespace App\Enums;

/**
 * pending ──paid on the gateway──▶ paid ──refund──▶ partially_refunded / refunded
 *    │
 *    ├──(booking's time to pay ran out)──▶ expired
 *    └──(gateway declined)──▶ failed
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Expired = 'expired';
    case Failed = 'failed';

    /** Money was received (some of it may have been refunded since). */
    public function isPaid(): bool
    {
        return in_array($this, [self::Paid, self::PartiallyRefunded, self::Refunded], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for payment',
            self::Paid => 'Paid',
            self::PartiallyRefunded => 'Partly refunded',
            self::Refunded => 'Refunded',
            self::Expired => 'Expired',
            self::Failed => 'Failed',
        };
    }
}
