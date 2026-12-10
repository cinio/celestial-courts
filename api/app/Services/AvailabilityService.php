<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtScheduleRule;
use App\Models\Facility;
use App\Models\FacilityOperatingHour;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Bookable slots for a court on a date:
 *
 *   open window  = the facility's operating hours for that weekday,
 *                  narrowed to the court's schedule rule if it has one
 *   slots        = slot_minutes steps from the window's start
 *   unavailable  = in the past, overlapping a block or an occupying
 *                  booking, without a price, or on an inactive court/facility
 *
 * All times are facility-local wall-clock values.
 */
class AvailabilityService
{
    public function __construct(
        protected PricingService $pricingService,
    ) {
    }

    /**
     * @return array<int, array{start_at: string, end_at: string, available: bool, price: ?string}>
     */
    public function slotsForCourt(Court $court, CarbonImmutable $date): array
    {
        $window = $this->openWindow($court, $date);

        if ($window === null) {
            return [];
        }

        [$open, $close] = $window;
        $dayStart = $date->startOfDay();
        $dayEnd = $dayStart->addDay();
        $step = (int) config('booking.slot_minutes');
        $now = LocalTime::nowAsWallClock();
        $bookable = $court->is_active && $court->facility->is_active;

        $busy = $this->busyIntervals($court, $dayStart, $dayEnd);
        $rules = $court->pricingRules()->get();

        $slots = [];
        $start = $date->setTimeFromTimeString($open);
        $last = $date->setTimeFromTimeString($close);

        while ($start->addMinutes($step) <= $last) {
            $end = $start->addMinutes($step);
            $price = $this->pricingService->ruleFor($rules, $date, $start->format('H:i'))?->price;

            $taken = $busy->contains(fn (array $interval) => $interval[0] < $end && $start < $interval[1]);

            $slots[] = [
                'start_at' => $start->format(LocalTime::FORMAT),
                'end_at' => $end->format(LocalTime::FORMAT),
                'available' => $bookable && $start > $now && !$taken && $price !== null,
                'price' => $price,
            ];

            $start = $end;
        }

        return $slots;
    }

    /**
     * Each active court of the facility (optionally one sport) with its slots.
     *
     * @return Collection<int, array{court: Court, slots: array}>
     */
    public function slotsForFacility(Facility $facility, CarbonImmutable $date, ?int $sportId = null): Collection
    {
        return $facility->courts()
            ->with(['sport', 'facility'])
            ->where('is_active', true)
            ->when($sportId, fn ($query) => $query->where('sport_id', $sportId))
            ->orderBy('court_number')
            ->orderBy('name')
            ->get()
            ->map(fn (Court $court) => ['court' => $court, 'slots' => $this->slotsForCourt($court, $date)]);
    }

    public function facilityHasAvailability(Facility $facility, CarbonImmutable $date, ?int $sportId = null): bool
    {
        return $this->slotsForFacility($facility, $date, $sportId)
            ->contains(fn (array $court) => collect($court['slots'])->contains('available', true));
    }

    /**
     * The facility's active courts that are free for the whole of
     * [start, end) on $date: every slot in the range exists, is contiguous
     * and is available. Each comes with the slots and their total price.
     *
     * @param  string  $start  "H:i"
     * @param  string  $end  "H:i"
     * @return Collection<int, array{court: Court, slots: array, total: string}>
     */
    public function courtsFreeFor(Facility $facility, CarbonImmutable $date, string $start, string $end, ?int $sportId = null): Collection
    {
        $from = $date->toDateString() . ' ' . $start;
        $to = $date->toDateString() . ' ' . $end;

        return $this->slotsForFacility($facility, $date, $sportId)
            ->map(function (array $entry) use ($from, $to) {
                $slots = collect($entry['slots'])
                    ->filter(fn (array $slot) => $slot['start_at'] >= $from && $slot['end_at'] <= $to)
                    ->values();

                $covers = $slots->isNotEmpty()
                    && $slots->first()['start_at'] === $from
                    && $slots->last()['end_at'] === $to
                    && $slots->every(fn (array $slot, int $i) => $i === 0 || $slots[$i - 1]['end_at'] === $slot['start_at'])
                    && $slots->every(fn (array $slot) => $slot['available']);

                return $covers ? [
                    'court' => $entry['court'],
                    'slots' => $slots->all(),
                    'total' => number_format($slots->sum(fn (array $slot) => (float) $slot['price']), 2, '.', ''),
                ] : null;
            })
            ->filter()
            ->values();
    }

    /**
     * The facility's hours for that weekday, narrowed by the court's
     * schedule rule. Null when closed.
     *
     * @return array{0: string, 1: string}|null  ["H:i", "H:i"]
     */
    public function openWindow(Court $court, CarbonImmutable $date): ?array
    {
        $day = $date->dayOfWeekIso;

        /** @var FacilityOperatingHour|null $hours */
        $hours = FacilityOperatingHour::query()
            ->where('facility_id', $court->facility_id)
            ->where('day_of_week', $day)
            ->first();

        if (!$hours || $hours->is_closed || $hours->open_time === null) {
            return null;
        }

        $open = substr($hours->open_time, 0, 5);
        $close = substr($hours->close_time, 0, 5);

        /** @var CourtScheduleRule|null $rule */
        $rule = $court->scheduleRules()
            ->where('day_of_week', $day)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhere('effective_from', '<=', $date->toDateString()))
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhere('effective_until', '>=', $date->toDateString()))
            ->first();

        if ($rule) {
            $open = max($open, substr($rule->start_time, 0, 5));
            $close = min($close, substr($rule->end_time, 0, 5));
        }

        return $open < $close ? [$open, $close] : null;
    }

    /**
     * Blocks and occupying bookings that overlap [from, to).
     *
     * @return Collection<int, array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private function busyIntervals(Court $court, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $blocks = $court->blocks()
            ->where('start_at', '<', $to)
            ->where('end_at', '>', $from)
            ->get(['start_at', 'end_at']);

        $bookings = Booking::query()
            ->where('court_id', $court->id)
            ->occupying()
            ->where('start_at', '<', $to)
            ->where('end_at', '>', $from)
            ->get(['start_at', 'end_at']);

        return $blocks->concat($bookings)->map(fn ($row) => [
            CarbonImmutable::parse($row->start_at),
            CarbonImmutable::parse($row->end_at),
        ])->values();
    }
}
