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

    public function isCancellable(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed], true);
    }
}
