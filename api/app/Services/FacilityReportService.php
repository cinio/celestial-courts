<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Facility;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * The owner's report for a facility over a date range (by play date,
 * facility-local). Payment is at the venue, so "revenue" is the total of
 * bookings that went ahead (confirmed, checked in, completed); no-shows
 * and cancellations are counted separately.
 */
class FacilityReportService
{
    public function build(Facility $facility, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $courts = $facility->courts()->orderBy('court_number')->get();

        $bookings = Booking::query()
            ->with('user')
            ->where('facility_id', $facility->id)
            ->where('start_at', '>=', $from->format('Y-m-d 00:00:00'))
            ->where('start_at', '<', $to->addDay()->format('Y-m-d 00:00:00'))
            ->whereNotIn('status', [BookingStatus::Expired->value, BookingStatus::Pending->value])
            ->get();

        $earning = $bookings->filter(fn (Booking $b) => in_array($b->status->value, BookingStatus::earning(), true));
        $played = $bookings->filter(fn (Booking $b) => $b->status !== BookingStatus::Cancelled);
        $cancelled = $bookings->filter(fn (Booking $b) => $b->status === BookingStatus::Cancelled);
        $noShows = $bookings->filter(fn (Booking $b) => $b->status === BookingStatus::NoShow);

        $openHoursPerCourt = $this->openHoursPerCourt($facility, $from, $to);
        $activeCourts = max(1, $courts->where('is_active', true)->count());
        $hoursBooked = $played->sum(fn (Booking $b) => $this->hours($b));
        $revenue = (float) $earning->sum('total_amount');

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'currency' => 'PHP',
            'summary' => [
                'bookings' => $played->count(),
                'revenue' => round($revenue, 2),
                'hours_booked' => round($hoursBooked, 1),
                'average_booking' => $earning->isNotEmpty() ? round($revenue / $earning->count(), 2) : 0.0,
                // Booked hours out of the hours the courts were open.
                'utilization' => $this->percent($hoursBooked, $openHoursPerCourt * $activeCourts),
                'cancelled' => $cancelled->count(),
                'cancellation_rate' => $this->percent($cancelled->count(), $bookings->count()),
                'no_shows' => $noShows->count(),
                'no_show_rate' => $this->percent($noShows->count(), $played->count()),
                'walk_ins' => $played->whereNull('user_id')->count(),
                'booked_by_staff' => $played->whereNotNull('booked_by')->count(),
                'booked_online' => $played->whereNull('booked_by')->count(),
            ],
            'by_day' => $this->byDay($played, $earning, $from, $to),
            'by_court' => $courts->map(function ($court) use ($played, $earning, $openHoursPerCourt) {
                $courtPlayed = $played->where('court_id', $court->id);
                $hours = $courtPlayed->sum(fn (Booking $b) => $this->hours($b));

                return [
                    'court_id' => $court->id,
                    'name' => $court->name,
                    'bookings' => $courtPlayed->count(),
                    'hours_booked' => round($hours, 1),
                    'revenue' => round((float) $earning->where('court_id', $court->id)->sum('total_amount'), 2),
                    'utilization' => $this->percent($hours, $openHoursPerCourt),
                ];
            })->values()->all(),
            'by_hour' => $this->byHour($played),
            'by_weekday' => collect(range(1, 7))->map(fn (int $day) => [
                'day_of_week' => $day,
                'bookings' => $played->filter(fn (Booking $b) => $b->start_at->dayOfWeekIso === $day)->count(),
            ])->all(),
            'top_customers' => $this->topCustomers($bookings, $earning),
        ];
    }

    /**
     * Hours one court was open over the range, from the weekly opening hours.
     */
    private function openHoursPerCourt(Facility $facility, CarbonImmutable $from, CarbonImmutable $to): float
    {
        $week = $facility->operatingHours()->get()->keyBy('day_of_week');

        return collect(CarbonPeriod::create($from, $to))->sum(function ($date) use ($week) {
            $day = $week->get($date->dayOfWeekIso);

            if (!$day || $day->is_closed || !$day->open_time || !$day->close_time) {
                return 0;
            }

            return max(0, (strtotime($day->close_time) - strtotime($day->open_time)) / 3600);
        });
    }

    private function byDay(Collection $played, Collection $earning, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $count = $played->countBy(fn (Booking $b) => $b->start_at->toDateString());
        $money = $earning->groupBy(fn (Booking $b) => $b->start_at->toDateString())->map(fn ($day) => (float) $day->sum('total_amount'));

        return collect(CarbonPeriod::create($from, $to))->map(fn ($date) => [
            'date' => $date->toDateString(),
            'bookings' => $count[$date->toDateString()] ?? 0,
            'revenue' => round($money[$date->toDateString()] ?? 0, 2),
        ])->all();
    }

    /**
     * Bookings in each hour of the day (a 2-hour booking counts in both hours).
     */
    private function byHour(Collection $played): array
    {
        $hours = array_fill(0, 24, 0);

        foreach ($played as $booking) {
            $end = $booking->end_at->toImmutable();

            for ($t = $booking->start_at->toImmutable(); $t < $end; $t = $t->addHour()) {
                $hours[(int) $t->format('G')]++;
            }
        }

        return collect($hours)->map(fn (int $count, int $hour) => ['hour' => $hour, 'bookings' => $count])
            ->filter(fn (array $row) => $row['bookings'] > 0)
            ->values()
            ->all();
    }

    private function topCustomers(Collection $bookings, Collection $earning): array
    {
        return $bookings
            ->groupBy(fn (Booking $b) => $b->user_id ? "user:{$b->user_id}" : 'guest:' . mb_strtolower((string) $b->guest_name))
            ->map(function (Collection $group) use ($earning) {
                $first = $group->first();

                return [
                    'user_id' => $first->user_id,
                    'name' => $first->user?->name ?? $first->guest_name ?? 'Guest',
                    'walk_in' => $first->user_id === null,
                    'bookings' => $group->where('status', '!=', BookingStatus::Cancelled)->count(),
                    'revenue' => round((float) $earning->whereIn('id', $group->pluck('id'))->sum('total_amount'), 2),
                    'no_shows' => $group->where('status', BookingStatus::NoShow)->count(),
                    'cancelled' => $group->where('status', BookingStatus::Cancelled)->count(),
                ];
            })
            ->sortByDesc(fn (array $row) => [$row['bookings'], $row['revenue']])
            ->take(5)
            ->values()
            ->all();
    }

    private function hours(Booking $booking): float
    {
        return $booking->start_at->diffInMinutes($booking->end_at) / 60;
    }

    private function percent(float $part, float $whole): float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : 0.0;
    }
}
