<?php

namespace App\Enums;

/**
 * pending ──confirm──▶ confirmed ──check-in──▶ checked_in ──(ends)──▶ completed
 *    │                    │  │
 *    │ (hold expires)     │  └──(start passes, staff)──▶ no_show
 *    ▼                    ▼
 * expired             cancelled   (pending can be cancelled too)
 */
enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';
    case Expired = 'expired';

    /**
     * Statuses whose time is taken. Pending only counts while its hold lasts.
     *
     * @return string[]
     */
    public static function occupying(): array
    {
        return [self::Pending->value, self::Confirmed->value, self::CheckedIn->value, self::Completed->value, self::NoShow->value];
    }

    /**
     * Statuses that count as revenue: the booking went ahead (payment is at
     * the venue). No-shows and cancellations do not count.
     *
     * @return string[]
     */
    public static function earning(): array
    {
        return [self::Confirmed->value, self::CheckedIn->value, self::Completed->value];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::CheckedIn => 'Checked in',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::NoShow => 'No-show',
            self::Expired => 'Expired',
        };
    }

    /** Confirmed and kept: what a late payment must not be refunded for. */
    public function isPaidFor(): bool
    {
        return in_array($this, [self::Confirmed, self::CheckedIn, self::Completed, self::NoShow], true);
    }

    public function isCancellable(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed], true);
    }
}
