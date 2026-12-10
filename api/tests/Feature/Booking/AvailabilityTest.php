<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\CourtPricingRule;
use App\Models\CourtScheduleRule;
use App\Models\FacilityOperatingHour;
use App\Models\Sport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBookableCourts;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use BuildsBookableCourts;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeLocalTime();
        $this->actingAsCustomer();
    }

    private function slots(Court $court, string $date = self::NEXT_MONDAY): array
    {
        return $this->getJson("/api/courts/{$court->id}/availability?date={$date}")
            ->assertOk()
            ->json('data.slots');
    }

    public function test_slots_follow_operating_hours_and_prices(): void
    {
        $court = $this->bookableCourt($this->bookableFacility(open: '08:00', close: '12:00'));
        CourtPricingRule::factory()->for($court)->create(['name' => 'Peak', 'start_time' => '10:00', 'end_time' => '12:00', 'price' => 450]);

        $this->getJson("/api/courts/{$court->id}/availability?date=" . self::NEXT_MONDAY)
            ->assertOk()
            ->assertJsonPath('data.date', self::NEXT_MONDAY)
            ->assertJsonPath('data.court_id', $court->id)
            ->assertJsonCount(4, 'data.slots')
            ->assertJsonPath('data.slots.0', [
                'start_at' => '2030-06-10 08:00',
                'end_at' => '2030-06-10 09:00',
                'available' => true,
                'price' => '300.00',
            ])
            ->assertJsonPath('data.slots.2.price', '450.00')
            ->assertJsonPath('data.slots.3.end_at', '2030-06-10 12:00');
    }

    public function test_a_schedule_rule_narrows_the_day(): void
    {
        $court = $this->bookableCourt($this->bookableFacility(open: '08:00', close: '22:00'));
        CourtScheduleRule::create(['court_id' => $court->id, 'day_of_week' => 1, 'start_time' => '17:00', 'end_time' => '20:00', 'is_active' => true]);

        $slots = $this->slots($court);
        $this->assertCount(3, $slots);
        $this->assertSame('2030-06-10 17:00', $slots[0]['start_at']);

        // Tuesday has no rule, so the full facility hours apply.
        $this->assertCount(14, $this->slots($court, '2030-06-11'));
    }

    public function test_closed_days_have_no_slots(): void
    {
        $court = $this->bookableCourt();
        FacilityOperatingHour::where('facility_id', $court->facility_id)->where('day_of_week', 1)
            ->update(['is_closed' => true, 'open_time' => null, 'close_time' => null]);

        $this->assertSame([], $this->slots($court));
    }

    public function test_blocks_and_bookings_take_slots_but_lapsed_holds_do_not(): void
    {
        $court = $this->bookableCourt($this->bookableFacility(open: '08:00', close: '13:00'));

        CourtBlock::create(['court_id' => $court->id, 'start_at' => '2030-06-10 08:30', 'end_at' => '2030-06-10 09:15', 'reason' => 'maintenance']);
        Booking::factory()->for($court)->at('2030-06-10 10:00')->create();
        Booking::factory()->for($court)->at('2030-06-10 11:00')->status(BookingStatus::Pending)
            ->create(['hold_expires_at' => now()->subMinute()]);
        Booking::factory()->for($court)->at('2030-06-10 12:00')->status(BookingStatus::Cancelled)->create();

        $this->assertSame(
            [false, false, false, true, true],
            array_column($this->slots($court), 'available'),
        );
    }

    public function test_past_slots_are_unavailable(): void
    {
        $this->freezeLocalTime('2030-06-10 10:30');
        $court = $this->bookableCourt($this->bookableFacility(open: '08:00', close: '13:00'));

        $this->assertSame([false, false, false, true, true], array_column($this->slots($court), 'available'));
    }

    public function test_unpriced_slots_and_inactive_courts_are_unavailable(): void
    {
        $facility = $this->bookableFacility(open: '16:00', close: '20:00');
        $court = Court::factory()->for($facility)->create();
        CourtPricingRule::factory()->for($court)->create(['name' => 'Evening', 'start_time' => '18:00', 'end_time' => '20:00', 'price' => 400]);

        $slots = $this->slots($court);
        $this->assertSame([false, false, true, true], array_column($slots, 'available'));
        $this->assertNull($slots[0]['price']);

        $court->update(['is_active' => false]);
        $this->assertSame([false, false, false, false], array_column($this->slots($court), 'available'));
    }

    public function test_facility_availability_lists_active_courts_by_sport(): void
    {
        $facility = $this->bookableFacility(open: '08:00', close: '10:00');
        $badminton = Sport::factory()->create(['name' => 'Badminton']);
        $tennis = Sport::factory()->create(['name' => 'Tennis']);
        $this->bookableCourt($facility)->update(['sport_id' => $badminton->id, 'court_number' => 1]);
        $this->bookableCourt($facility)->update(['sport_id' => $tennis->id, 'court_number' => 2]);
        $this->bookableCourt($facility)->update(['sport_id' => $tennis->id, 'is_active' => false]);

        $this->getJson("/api/facilities/{$facility->id}/availability?date=" . self::NEXT_MONDAY)
            ->assertOk()
            ->assertJsonCount(2, 'data.courts')
            ->assertJsonPath('data.courts.0.sport.name', 'Badminton')
            ->assertJsonCount(2, 'data.courts.0.slots');

        $this->getJson("/api/facilities/{$facility->id}/availability?date=" . self::NEXT_MONDAY . "&sport_id={$tennis->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.courts')
            ->assertJsonPath('data.courts.0.sport.name', 'Tennis');
    }

    public function test_date_must_be_within_the_booking_window(): void
    {
        $court = $this->bookableCourt();

        $this->getJson("/api/courts/{$court->id}/availability")->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->getJson("/api/courts/{$court->id}/availability?date=2030-06-02")->assertUnprocessable();
        $this->getJson("/api/courts/{$court->id}/availability?date=2030-08-03")->assertUnprocessable();
        $this->getJson("/api/courts/{$court->id}/availability?date=2030-06-03")->assertOk();
        $this->getJson("/api/courts/{$court->id}/availability?date=2030-08-02")->assertOk();
    }
}
