<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Console\Command;

/**
 * Sweep for lapsed holds whose ExpireBookingHold job never ran.
 * Availability already ignores them; this tidies status and slot rows.
 */
class ExpireBookingHolds extends Command
{
    protected $signature = 'bookings:expire-holds';

    protected $description = 'Expire pending bookings whose hold has lapsed';

    public function handle(BookingService $bookingService): int
    {
        $expired = Booking::where('status', BookingStatus::Pending->value)
            ->where('hold_expires_at', '<=', now())
            ->get()
            ->filter(fn (Booking $booking) => $bookingService->expireIfLapsed($booking))
            ->count();

        $this->info("Expired {$expired} hold(s).");

        return self::SUCCESS;
    }
}
