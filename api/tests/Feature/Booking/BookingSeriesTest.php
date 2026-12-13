<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Enums\StaffPermission;
use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBookableCourts;
use Tests\Concerns\PaysOnline;
use Tests\TestCase;

class BookingSeriesTest extends TestCase
{
    use BuildsBookableCourts;
    use PaysOnline;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeLocalTime();
    }

    private function payload(Court $court, int $weeks = 4, array $overrides = []): array
    {
        return [...$this->holdPayload($court, '17:00', '20:00'), 'weeks' => $weeks, ...$overrides];
    }

    private function takeWeek(Court $court, string $date): void
    {
        Booking::factory()->for($court)->at("{$date} 18:00")->withSlots()->create([
            'user_id' => User::factory()->customer()->create()->id,
        ]);
    }

    public function test_preview_lists_every_week_with_its_price(): void
    {
        $this->actingAsCustomer();
        $court = $this->bookableCourt();
        $this->takeWeek($court, '2030-06-24');

        $this->postJson('/api/booking-series/preview', $this->payload($court))
            ->assertOk()
            ->assertJsonCount(4, 'data.weeks')
            ->assertJsonPath('data.weeks.1.start_at', '2030-06-17 17:00')
            ->assertJsonPath('data.weeks.2.available', false)
            ->assertJsonPath('data.available', 3)
            ->assertJsonPath('data.total', 2700);
    }

    public function test_customer_books_every_week_and_pays_for_all_upfront(): void
    {
        $customer = $this->actingAsCustomer();
        $court = $this->bookableCourt();

        $id = $this->postJson('/api/booking-series', $this->payload($court))
            ->assertCreated()
            ->assertJsonPath('data.series.booked_weeks', 4)
            ->assertJsonPath('data.series.awaiting_payment', true)
            ->assertJsonPath('data.series.payment', null)
            ->assertJsonPath('data.series.day_of_week', 1)
            ->assertJsonPath('data.series.start_time', '17:00')
            ->assertJsonCount(4, 'data.series.bookings')
            ->json('data.series.id');

        $bookings = Booking::where('series_id', $id)->get();
        $this->assertCount(4, $bookings);
        $this->assertTrue($bookings->every(fn (Booking $b) => $b->status === BookingStatus::Pending && $b->user_id === $customer->id));

        // One payment for every week.
        $payment = $this->payOnline($id, series: true);
        $this->assertSame((float) $bookings->sum('total_amount'), (float) $payment->amount);
        $this->assertTrue(Booking::where('series_id', $id)->get()->every(fn (Booking $b) => $b->status === BookingStatus::Confirmed));

        $this->getJson("/api/booking-series/{$id}")
            ->assertOk()
            ->assertJsonPath('data.awaiting_payment', false)
            ->assertJsonPath('data.payment.status', 'paid')
            ->assertJsonPath('data.bookings.0.payment.for_weekly_booking', true);
        $this->getJson('/api/booking-series')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_taken_weeks_are_refused_unless_skipped(): void
    {
        $this->actingAsCustomer();
        $court = $this->bookableCourt();
        $this->takeWeek($court, '2030-06-24');

        $this->postJson('/api/booking-series', $this->payload($court))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('weeks');
        $this->assertSame(0, BookingSeries::count());

        $this->postJson('/api/booking-series', $this->payload($court, 4, ['skip_unavailable' => true]))
            ->assertCreated()
            ->assertJsonPath('data.series.booked_weeks', 3)
            ->assertJsonCount(1, 'data.skipped');
    }

    public function test_weeks_are_limited(): void
    {
        $this->actingAsCustomer();
        $court = $this->bookableCourt();

        $this->postJson('/api/booking-series/preview', $this->payload($court, 1))->assertJsonValidationErrors('weeks');
        $this->postJson('/api/booking-series/preview', $this->payload($court, 9))->assertJsonValidationErrors('weeks');
    }

    public function test_a_customer_can_run_only_a_few_weekly_bookings(): void
    {
        config(['booking.max_active_series' => 1]);
        $this->actingAsCustomer();
        $court = $this->bookableCourt();

        $this->postJson('/api/booking-series', $this->payload($court, 2))->assertCreated();
        $this->postJson('/api/booking-series', $this->payload($court, 2, $this->holdPayload($court, '08:00', '09:00')))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('court_id');
    }

    public function test_cancelling_the_rest_cancels_every_upcoming_week(): void
    {
        $this->actingAsCustomer();
        $court = $this->bookableCourt();
        $id = $this->postJson('/api/booking-series', $this->payload($court, 3))->json('data.series.id');

        $this->postJson("/api/booking-series/{$id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', BookingSeries::CANCELLED)
            ->assertJsonPath('data.upcoming_weeks', 0);

        $this->assertSame(3, Booking::where('series_id', $id)->where('status', BookingStatus::Cancelled)->count());
    }

    public function test_only_the_customer_or_facility_staff_see_and_cancel_it(): void
    {
        $this->actingAsCustomer();
        $court = $this->bookableCourt();
        $id = $this->postJson('/api/booking-series', $this->payload($court, 2))->json('data.series.id');

        $this->actingAsCustomer();
        $this->getJson("/api/booking-series/{$id}")->assertForbidden();
        $this->postJson("/api/booking-series/{$id}/cancel")->assertForbidden();

        $this->actingAsStaffAt($court->facility, StaffPermission::CheckIn);
        $this->getJson("/api/booking-series/{$id}")->assertOk();
        $this->postJson("/api/booking-series/{$id}/cancel")->assertForbidden();

        $this->actingAsStaffAt($court->facility, StaffPermission::ManageBookings);
        $this->postJson("/api/booking-series/{$id}/cancel")->assertOk();
    }
}
