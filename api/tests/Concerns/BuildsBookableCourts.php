<?php

namespace Tests\Concerns;

use App\Models\CancellationPolicy;
use App\Models\Court;
use App\Models\CourtPricingRule;
use App\Models\Facility;
use App\Models\FacilityOperatingHour;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Booking tests run at a fixed facility-local time: Monday 2030-06-03 08:00
 * (Asia/Manila). Most bookings are for the following Monday, 2030-06-10.
 */
trait BuildsBookableCourts
{
    protected const NEXT_MONDAY = '2030-06-10';

    protected function freezeLocalTime(string $localDateTime = '2030-06-03 08:00'): void
    {
        $this->travelTo(CarbonImmutable::parse($localDateTime, config('app.local_timezone')));
    }

    /**
     * A facility open every day $open-$close, with a refund policy of 100%
     * from 24h before and 50% from 2h before.
     */
    protected function bookableFacility(?User $owner = null, string $open = '08:00', string $close = '22:00', array $attributes = []): Facility
    {
        $facility = Facility::factory()->create([
            'owner_id' => ($owner ?? User::factory()->facilityOwner()->create())->id,
            ...$attributes,
        ]);

        foreach (range(1, 7) as $day) {
            FacilityOperatingHour::create([
                'facility_id' => $facility->id,
                'day_of_week' => $day,
                'open_time' => $open,
                'close_time' => $close,
                'is_closed' => false,
            ]);
        }

        CancellationPolicy::factory()
            ->for($facility)
            ->withRules([24 => 100, 2 => 50])
            ->create(['is_default' => true]);

        return $facility;
    }

    /**
     * A court with a 300 base price, at a new bookable facility unless given one.
     */
    protected function bookableCourt(?Facility $facility = null, string $price = '300.00'): Court
    {
        $court = Court::factory()->for($facility ?? $this->bookableFacility())->create();

        CourtPricingRule::factory()->for($court)->create(['price' => $price]);

        return $court;
    }

    protected function holdPayload(Court $court, string $start = '10:00', string $end = '11:00', string $date = self::NEXT_MONDAY): array
    {
        return [
            'court_id' => $court->id,
            'start_at' => "{$date} {$start}",
            'end_at' => "{$date} {$end}",
        ];
    }
}
