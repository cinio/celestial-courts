<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class CompleteFinishedBookings extends Command
{
    protected $signature = 'bookings:complete-finished';

    protected $description = 'Mark checked-in bookings whose time is over as completed';

    public function handle(BookingService $bookingService): int
    {
        $count = $bookingService->completeFinished();

        $this->info("Completed {$count} booking(s).");

        return self::SUCCESS;
    }
}
