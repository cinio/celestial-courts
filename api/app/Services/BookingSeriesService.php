<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\Court;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * A customer's weekly booking: the same court and time every week for a
 * number of weeks (e.g. Mondays 17:00-20:00 for 8 weeks).
 *
 * Each week is an ordinary confirmed booking with series_id set, so
 * availability, check-in, no-shows and cancellation work as for any
 * booking. Payment is per week at the venue (no upfront charge); each week
 * can be cancelled on its own under the facility's cancellation rules, or
 * the rest of the series at once.
 */
class BookingSeriesService
{
    public function __construct(
        protected BookingService $bookingService,
    ) {
    }

    /**
     * Every week of the series with whether it is free and its price.
     *
     * @return array{weeks: array<int, array{start_at: string, end_at: string, available: bool, price: float, reason: ?string}>, available: int, total: float}
     */
    public function preview(Court $court, string $startAt, string $endAt, int $weeks): array
    {
        $first = CarbonImmutable::createFromFormat('Y-m-d H:i', $startAt);
        $last = CarbonImmutable::createFromFormat('Y-m-d H:i', $endAt);

        $rows = collect(range(0, $weeks - 1))->map(function (int $week) use ($court, $first, $last) {
            $start = $first->addWeeks($week)->format('Y-m-d H:i');
            $end = $last->addWeeks($week)->format('Y-m-d H:i');
            [$available, $price, $reason] = $this->bookingService->quote($court, $start, $end);

            return ['start_at' => $start, 'end_at' => $end, 'available' => $available, 'price' => $price, 'reason' => $reason];
        });

        return [
            'weeks' => $rows->all(),
            'available' => $rows->where('available', true)->count(),
            'total' => round($rows->where('available', true)->sum('price'), 2),
        ];
    }

    /**
     * Book every free week. With skip_unavailable false, any taken week is a
     * 422 listing them; with it true those weeks are left out.
     *
     * @return array{series: BookingSeries, skipped: array<int, string>}
     */
    public function create(User $customer, Court $court, array $data): array
    {
        $active = BookingSeries::where('user_id', $customer->id)
            ->where('status', BookingSeries::ACTIVE)
            ->whereHas('bookings', fn ($q) => $q->where('start_at', '>', now()))
            ->count();

        if ($active >= (int) config('booking.max_active_series')) {
            throw ValidationException::withMessages([
                'court_id' => ['You already have ' . config('booking.max_active_series') . ' weekly bookings running. Cancel one first.'],
            ]);
        }

        $preview = $this->preview($court, $data['start_at'], $data['end_at'], (int) $data['weeks']);
        $taken = collect($preview['weeks'])->where('available', false);

        if ($taken->isNotEmpty() && empty($data['skip_unavailable'])) {
            throw ValidationException::withMessages([
                'weeks' => $taken->map(fn (array $week) => $this->label($week) . ': ' . mb_strtolower($week['reason']))->values()->all(),
            ]);
        }

        if ($preview['available'] === 0) {
            throw ValidationException::withMessages(['weeks' => ['None of those weeks are free.']]);
        }

        $first = CarbonImmutable::createFromFormat('Y-m-d H:i', $data['start_at']);

        $series = BookingSeries::create([
            'user_id' => $customer->id,
            'facility_id' => $court->facility_id,
            'court_id' => $court->id,
            'day_of_week' => $first->dayOfWeekIso,
            'start_time' => substr($data['start_at'], 11, 5),
            'end_time' => substr($data['end_at'], 11, 5),
            'starts_on' => $first->toDateString(),
            'weeks' => (int) $data['weeks'],
            'status' => BookingSeries::ACTIVE,
            'notes' => $data['notes'] ?? null,
        ]);

        $skipped = $taken->map(fn (array $week) => $this->label($week) . ': ' . mb_strtolower($week['reason']))->values()->all();
        $booked = 0;

        foreach (collect($preview['weeks'])->where('available', true) as $week) {
            try {
                $this->bookingService->bookSeriesWeek($customer, $court, $week['start_at'], $week['end_at'], $series->id, $data['notes'] ?? null);
                $booked++;
            } catch (ValidationException|ConflictHttpException) {
                // Taken between the preview and now.
                $skipped[] = $this->label($week) . ': already taken';
            }
        }

        if ($booked === 0) {
            $series->delete();

            throw ValidationException::withMessages(['weeks' => ['Those weeks were just taken. Please pick another time.']]);
        }

        return ['series' => $series, 'skipped' => $skipped];
    }

    /**
     * Cancel every week that hasn't started yet, each under its own
     * cancellation rules. Weeks already played stay as they are.
     */
    public function cancel(BookingSeries $series, User $actor, bool $byFacility, ?string $reason = null): BookingSeries
    {
        DB::transaction(function () use ($series, $actor, $byFacility, $reason) {
            $series->bookings()
                ->get()
                ->filter(fn (Booking $booking) => $booking->status->isCancellable() && $booking->hoursUntilStart() > 0)
                ->each(fn (Booking $booking) => $this->bookingService->cancel($booking, $actor, $byFacility, $reason));

            $series->update(['status' => BookingSeries::CANCELLED, 'cancelled_at' => now()]);
        });

        return $series->refresh();
    }

    private function label(array $week): string
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $week['start_at']);

        return $start->format('D M j');
    }
}
