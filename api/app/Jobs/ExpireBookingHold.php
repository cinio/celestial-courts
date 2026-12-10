<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Dispatched with a delay when a hold is made. Safe to run early or twice:
 * it only expires a booking that is still pending past its hold.
 * (Availability already ignores lapsed holds; this tidies up the status and
 * frees the slot rows. bookings:expire-holds is the safety net.)
 */
class ExpireBookingHold implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $bookingId,
    ) {
    }

    public function handle(BookingService $bookingService): void
    {
        $booking = Booking::find($this->bookingId);

        if ($booking) {
            $bookingService->expireIfLapsed($booking);
        }
    }
}
