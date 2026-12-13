<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Enums\StaffPermission;
use App\Jobs\ExpireBookingHold;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\CourtPricingRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\BuildsBookableCourts;
use Tests\Concerns\PaysOnline;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use BuildsBookableCourts;
    use PaysOnline;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeLocalTime();
    }

    private function hold(Court $court, string $start = '10:00', string $end = '11:00', string $date = self::NEXT_MONDAY): Booking
    {
        $id = $this->postJson('/api/bookings', $this->holdPayload($court, $start, $end, $date))
            ->assertCreated()
            ->json('data.id');

        return Booking::findOrFail($id);
    }

    /**
     * A confirmed booking by a new customer, starting at $localStart.
     */
    private function confirmedBooking(Court $court, string $localStart, ?User $customer = null): Booking
    {
        return Booking::factory()->for($court)->at($localStart)->withSlots()->create([
            'user_id' => ($customer ?? User::factory()->customer()->create())->id,
            'cancellation_rules' => [
                ['hours_before_booking' => 24, 'refund_percentage' => 100.0],
                ['hours_before_booking' => 2, 'refund_percentage' => 50.0],
            ],
        ]);
    }

    public function test_customer_holds_then_pays_to_confirm(): void
    {
        $customer = $this->actingAsCustomer();
        $court = $this->bookableCourt();
        CourtPricingRule::factory()->for($court)->create(['name' => 'Peak', 'start_time' => '11:00', 'end_time' => '13:00', 'price' => 450]);

        $response = $this->postJson('/api/bookings', [...$this->holdPayload($court, '10:00', '12:00'), 'notes' => 'Bringing my own shuttlecocks'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.court.id', $court->id)
            ->assertJsonPath('data.facility.id', $court->facility_id)
            ->assertJsonPath('data.start_at', '2030-06-10 10:00')
            ->assertJsonPath('data.end_at', '2030-06-10 12:00')
            ->assertJsonPath('data.total_amount', '750.00')
            ->assertJsonPath('data.price_breakdown.1', ['start_at' => '2030-06-10 11:00', 'end_at' => '2030-06-10 12:00', 'price' => '450.00'])
            ->assertJsonPath('data.customer.id', $customer->id)
            ->assertJsonPath('data.cancellation_rules.0.hours_before_booking', 24)
            ->assertJsonPath('data.payment', null)
            ->assertJsonPath('data.hold_expires_at', now()->addMinutes(15)->toISOString())
            ->assertJsonPath('data.notes', 'Bringing my own shuttlecocks');

        $this->assertMatchesRegularExpression('/^CC-\d{6}-[A-Z0-9]{6}$/', $response->json('data.booking_number'));
        $this->assertSame(2, BookingSlot::count());

        $id = $response->json('data.id');

        // Customers confirm by paying, not by asking.
        $this->postJson("/api/bookings/{$id}/confirm")->assertForbidden();

        $this->payOnline($id);

        $this->getJson("/api/bookings/{$id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.hold_expires_at', null)
            ->assertJsonPath('data.payment.status', 'paid')
            ->assertJsonPath('data.payment.method', 'gcash')
            ->assertJsonPath('data.payment.amount', '750.00');

        $this->postJson("/api/bookings/{$id}/pay")->assertUnprocessable();
    }

    public function test_holding_queues_the_expiry_job(): void
    {
        Queue::fake();
        $this->actingAsCustomer();

        $booking = $this->hold($this->bookableCourt());

        Queue::assertPushed(ExpireBookingHold::class, fn (ExpireBookingHold $job) => $job->bookingId === $booking->id);
    }

    public function test_a_hold_must_be_whole_available_slots(): void
    {
        $this->actingAsCustomer();
        $court = $this->bookableCourt();
        $this->confirmedBooking($court, '2030-06-10 14:00');

        $this->postJson('/api/bookings', $this->holdPayload($court, '10:30', '11:30'))->assertUnprocessable()->assertJsonValidationErrors('start_at');
        $this->postJson('/api/bookings', $this->holdPayload($court, '06:00', '07:00'))->assertUnprocessable()->assertJsonValidationErrors('start_at');
        $this->postJson('/api/bookings', $this->holdPayload($court, '13:00', '15:00'))->assertUnprocessable()->assertJsonValidationErrors('start_at');
        $this->postJson('/api/bookings', $this->holdPayload($court, '10:00', '17:00'))->assertUnprocessable()->assertJsonValidationErrors('end_at');
        $this->postJson('/api/bookings', $this->holdPayload($court, '11:00', '10:00'))->assertUnprocessable()->assertJsonValidationErrors('end_at');
        $this->postJson('/api/bookings', [...$this->holdPayload($court, '21:00'), 'end_at' => '2030-06-11 09:00'])->assertUnprocessable()->assertJsonValidationErrors('end_at');
        $this->postJson('/api/bookings', $this->holdPayload($court, '10:00', '11:00', '2030-06-02'))->assertUnprocessable();
        $this->postJson('/api/bookings', [...$this->holdPayload($court), 'start_at' => '2030-06-10T10:00:00Z'])->assertUnprocessable()->assertJsonValidationErrors('start_at');

        $this->assertSame(0, Booking::where('status', 'pending')->count());
    }

    public function test_the_same_slot_cannot_be_booked_twice(): void
    {
        $court = $this->bookableCourt();

        $this->actingAsCustomer();
        $this->hold($court, '10:00', '12:00');

        $this->actingAsCustomer();
        $this->postJson('/api/bookings', $this->holdPayload($court, '11:00', '12:00'))->assertUnprocessable();
        $this->hold($court, '12:00', '13:00');
    }

    public function test_a_race_that_slips_past_the_check_is_a_conflict(): void
    {
        $this->actingAsCustomer();
        $court = $this->bookableCourt();

        // A slot row the availability check does not see, as if another
        // request inserted it between our check and our insert.
        $stale = Booking::factory()->for($court)->at('2030-06-10 10:00')->status(BookingStatus::Cancelled)->withSlots()->create();

        $this->postJson('/api/bookings', $this->holdPayload($court))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Someone just booked that time. Please pick another slot.');

        $this->assertSame(1, Booking::count());
        $this->assertSame($stale->id, BookingSlot::sole()->booking_id);
    }

    public function test_customers_have_a_limit_on_unconfirmed_holds(): void
    {
        $this->actingAsCustomer();
        $court = $this->bookableCourt();

        foreach (['10:00', '11:00', '12:00'] as $start) {
            $this->hold($court, $start, substr_replace($start, (string) ((int) $start + 1), 0, 2));
        }

        $this->postJson('/api/bookings', $this->holdPayload($court, '15:00', '16:00'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('court_id');
    }

    public function test_lapsed_holds_free_the_slot_and_cannot_be_confirmed(): void
    {
        $this->actingAsCustomer();
        $court = $this->bookableCourt();
        $booking = $this->hold($court);

        $this->travel(16)->minutes();

        $this->postJson("/api/bookings/{$booking->id}/pay")
            ->assertUnprocessable()
            ->assertJsonPath('errors.booking.0', 'The time to pay has run out. Please book again.');

        // Someone else can take it straight away; the old hold is expired on the way.
        $this->actingAsCustomer();
        $this->hold($court);
        $this->assertSame(BookingStatus::Expired, $booking->refresh()->status);
    }

    public function test_the_sweep_command_expires_lapsed_holds(): void
    {
        $this->actingAsCustomer();
        $court = $this->bookableCourt();
        $lapsed = $this->hold($court, '10:00', '11:00');
        $this->travel(10)->minutes();
        $live = $this->hold($court, '11:00', '12:00');
        $this->travel(6)->minutes();

        $this->artisan('bookings:expire-holds')->expectsOutput('Expired 1 hold(s).')->assertSuccessful();

        $this->assertSame(BookingStatus::Expired, $lapsed->refresh()->status);
        $this->assertSame(BookingStatus::Pending, $live->refresh()->status);
        $this->assertSame([$live->id], BookingSlot::pluck('booking_id')->all());
    }

    public function test_only_the_customer_and_facility_managers_can_see_a_booking(): void
    {
        $court = $this->bookableCourt();
        $customer = User::factory()->customer()->create();
        $booking = $this->confirmedBooking($court, '2030-06-10 10:00', $customer);

        $this->actingAsUser($customer);
        $this->getJson("/api/bookings/{$booking->id}")->assertOk()->assertJsonPath('data.customer.email', $customer->email);

        $this->actingAsCustomer();
        $this->getJson("/api/bookings/{$booking->id}")->assertForbidden();
        $this->postJson("/api/bookings/{$booking->id}/cancel")->assertForbidden();

        $this->actingAsUser($court->facility->owner);
        $this->getJson("/api/bookings/{$booking->id}")->assertOk();

        $this->actingAsStaffAt($court->facility, StaffPermission::ManageCourts);
        $this->getJson("/api/bookings/{$booking->id}")->assertForbidden();

        $this->actingAsStaffAt($court->facility, StaffPermission::CheckIn);
        $this->getJson("/api/bookings/{$booking->id}")->assertOk();
    }

    public function test_the_customer_or_staff_who_manage_bookings_can_confirm(): void
    {
        $court = $this->bookableCourt();
        $this->actingAsCustomer();
        $first = $this->hold($court, '10:00', '11:00');
        $second = $this->hold($court, '12:00', '13:00');

        $this->actingAsCustomer();
        $this->postJson("/api/bookings/{$first->id}/confirm")->assertForbidden();

        $this->actingAsStaffAt($court->facility, StaffPermission::CheckIn);
        $this->postJson("/api/bookings/{$first->id}/confirm")->assertForbidden();

        // e.g. the customer paid at the counter
        $this->actingAsStaffAt($court->facility, StaffPermission::ManageBookings);
        $this->postJson("/api/bookings/{$first->id}/confirm")->assertOk()->assertJsonPath('data.status', 'confirmed');

        $this->actingAsUser($court->facility->owner);
        $this->postJson("/api/bookings/{$second->id}/confirm")->assertOk()->assertJsonPath('data.status', 'confirmed');
    }

    public function test_customer_refund_follows_the_rules_copied_at_booking(): void
    {
        $court = $this->bookableCourt();
        $customer = $this->actingAsCustomer();

        // Booked days ahead: full refund.
        $early = $this->confirmedBooking($court, '2030-06-10 10:00', $customer);
        $this->postJson("/api/bookings/{$early->id}/cancel", ['reason' => 'Plans changed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.refund_percentage', 100)
            ->assertJsonPath('data.cancellation_reason', 'Plans changed');
        $this->assertSame(0, $early->slots()->count());

        // Editing the facility's policy afterwards does not change existing bookings.
        $court->facility->defaultCancellationPolicy->rules()->update(['refund_percentage' => 0]);

        $soon = $this->confirmedBooking($court, '2030-06-03 13:00', $customer); // 5h ahead
        $this->postJson("/api/bookings/{$soon->id}/cancel")->assertOk()->assertJsonPath('data.refund_percentage', 50);

        $late = $this->confirmedBooking($court, '2030-06-03 09:00', $customer); // 1h ahead
        $this->postJson("/api/bookings/{$late->id}/cancel")->assertOk()->assertJsonPath('data.refund_percentage', 0);

        $this->postJson("/api/bookings/{$late->id}/cancel")->assertUnprocessable();
    }

    public function test_customers_cannot_cancel_after_the_start_but_the_facility_can(): void
    {
        $court = $this->bookableCourt();
        $customer = $this->actingAsCustomer();
        $booking = $this->confirmedBooking($court, '2030-06-03 08:00', $customer);

        $this->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertUnprocessable()
            ->assertJsonPath('errors.booking.0', 'This booking has already started.');

        $staff = $this->actingAsStaffAt($court->facility, StaffPermission::ManageBookings);
        $this->postJson("/api/bookings/{$booking->id}/cancel", ['reason' => 'Court flooded'])
            ->assertOk()
            ->assertJsonPath('data.refund_percentage', 100);

        $this->assertSame($staff->id, $booking->refresh()->cancelled_by);
    }

    public function test_cancelling_a_pending_hold_is_a_full_refund(): void
    {
        $this->actingAsCustomer();
        // 1h ahead, where a confirmed booking would get nothing back.
        $booking = $this->hold($this->bookableCourt(), '09:00', '10:00', '2030-06-03');

        $this->postJson("/api/bookings/{$booking->id}/cancel")->assertOk()->assertJsonPath('data.refund_percentage', 100);
    }

    public function test_check_in_opens_shortly_before_the_start(): void
    {
        $court = $this->bookableCourt();
        $booking = $this->confirmedBooking($court, '2030-06-03 09:00');

        $this->actingAsStaffAt($court->facility, StaffPermission::ManageCourts);
        $this->postJson("/api/bookings/{$booking->id}/check-in")->assertForbidden();

        $this->actingAsStaffAt($court->facility, StaffPermission::CheckIn);
        $this->postJson("/api/bookings/{$booking->id}/check-in")->assertUnprocessable(); // 60 min early

        $this->travel(31)->minutes();
        $this->postJson("/api/bookings/{$booking->id}/check-in")
            ->assertOk()
            ->assertJsonPath('data.status', 'checked_in')
            ->assertJsonPath('data.checked_in_at', now()->toISOString());

        $this->postJson("/api/bookings/{$booking->id}/check-in")->assertUnprocessable();

        // Completed once its time is over.
        $this->artisan('bookings:complete-finished')->expectsOutput('Completed 0 booking(s).');
        $this->travel(90)->minutes();
        $this->artisan('bookings:complete-finished')->expectsOutput('Completed 1 booking(s).');
        $this->assertSame(BookingStatus::Completed, $booking->refresh()->status);
    }

    public function test_no_show_only_after_the_start(): void
    {
        $court = $this->bookableCourt();
        $booking = $this->confirmedBooking($court, '2030-06-03 09:00');
        $this->actingAsUser($court->facility->owner);

        $this->postJson("/api/bookings/{$booking->id}/no-show")->assertUnprocessable();

        $this->travel(61)->minutes();
        $this->postJson("/api/bookings/{$booking->id}/no-show")->assertOk()->assertJsonPath('data.status', 'no_show');

        // A no-show still occupies its slot.
        $this->actingAsCustomer();
        $this->postJson('/api/bookings', $this->holdPayload($court, '09:00', '10:00', '2030-06-03'))->assertUnprocessable();
    }

    public function test_staff_can_book_for_a_guest_or_a_customer_account(): void
    {
        $court = $this->bookableCourt();
        $customer = User::factory()->customer()->create(['email' => 'ana@example.com']);
        $staff = $this->actingAsStaffAt($court->facility, StaffPermission::ManageBookings);
        $url = "/api/facilities/{$court->facility_id}/bookings";

        $this->postJson($url, [...$this->holdPayload($court), 'guest_name' => 'Walk-in Juan', 'guest_phone' => '09171234567'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.customer', ['id' => null, 'name' => 'Walk-in Juan', 'email' => null, 'phone' => '09171234567'])
            ->assertJsonPath('data.booked_by_staff', true);

        $this->postJson($url, [...$this->holdPayload($court, '11:00', '12:00'), 'customer_email' => 'ana@example.com'])
            ->assertCreated()
            ->assertJsonPath('data.customer.id', $customer->id);

        $this->assertSame(2, Booking::where('booked_by', $staff->id)->count());

        $this->postJson($url, $this->holdPayload($court, '12:00', '13:00'))->assertUnprocessable()->assertJsonValidationErrors(['customer_email', 'guest_name']);
        $this->postJson($url, [...$this->holdPayload($court, '12:00', '13:00'), 'customer_email' => 'nobody@example.com'])->assertUnprocessable();
        $this->postJson($url, [...$this->holdPayload($court, '10:00', '11:00'), 'guest_name' => 'Late'])->assertUnprocessable();

        $otherCourt = $this->bookableCourt();
        $this->postJson($url, [...$this->holdPayload($otherCourt), 'guest_name' => 'X'])->assertUnprocessable()->assertJsonValidationErrors('court_id');
    }

    public function test_check_in_staff_book_walk_ins_but_not_for_accounts(): void
    {
        $court = $this->bookableCourt();
        $account = User::factory()->customer()->create();
        $url = "/api/facilities/{$court->facility_id}/bookings";

        $this->actingAsStaffAt($court->facility, StaffPermission::CheckIn);
        $this->postJson($url, [...$this->holdPayload($court), 'guest_name' => 'Walk-in'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'confirmed');
        $this->postJson($url, [...$this->holdPayload($court, '12:00', '13:00'), 'customer_email' => $account->email])->assertForbidden();

        // Staff without a front-desk permission can't book at all.
        $this->actingAsStaffAt($court->facility, StaffPermission::ManagePricing);
        $this->postJson($url, [...$this->holdPayload($court, '14:00', '15:00'), 'guest_name' => 'Walk-in'])->assertForbidden();

        $this->actingAsCustomer();
        $this->postJson("/api/facilities/{$court->facility_id}/bookings", [])->assertForbidden();
    }

    public function test_customers_list_their_bookings_by_scope(): void
    {
        $court = $this->bookableCourt();
        $customer = $this->actingAsCustomer();

        $upcoming = $this->confirmedBooking($court, '2030-06-10 10:00', $customer);
        $past = Booking::factory()->for($court)->at('2030-06-01 10:00')->status(BookingStatus::Completed)->create(['user_id' => $customer->id]);
        $cancelled = Booking::factory()->for($court)->at('2030-06-11 10:00')->status(BookingStatus::Cancelled)->create(['user_id' => $customer->id]);
        $this->confirmedBooking($court, '2030-06-10 12:00'); // someone else's

        $this->getJson('/api/bookings')->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/bookings?scope=upcoming')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $upcoming->id);
        $this->getJson('/api/bookings?scope=past')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $past->id);
        $this->getJson('/api/bookings?scope=cancelled')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $cancelled->id);
        $this->getJson('/api/bookings?scope=soon')->assertUnprocessable();
        $this->getJson('/api/bookings?per_page=1')->assertJsonCount(1, 'data')->assertJsonPath('meta.last_page', 3);
    }

    public function test_facility_managers_list_the_facilitys_bookings(): void
    {
        $court = $this->bookableCourt();
        $secondCourt = $this->bookableCourt($court->facility);
        $this->confirmedBooking($court, '2030-06-10 10:00');
        $this->confirmedBooking($secondCourt, '2030-06-10 10:00');
        $this->confirmedBooking($court, '2030-06-11 10:00');
        Booking::factory()->for($court)->at('2030-06-10 12:00')->status(BookingStatus::Expired)->create();
        $this->confirmedBooking($this->bookableCourt(), '2030-06-10 10:00'); // another facility
        $url = "/api/facilities/{$court->facility_id}/bookings";

        $this->actingAsStaffAt($court->facility, StaffPermission::CheckIn);
        $this->getJson($url)->assertOk()->assertJsonCount(3, 'data');
        $this->getJson("{$url}?date=2030-06-10")->assertJsonCount(2, 'data');
        $this->getJson("{$url}?date=2030-06-10&court_id={$secondCourt->id}")->assertJsonCount(1, 'data');
        $this->getJson("{$url}?status=expired")->assertJsonCount(1, 'data');

        $this->actingAsCustomer();
        $this->getJson($url)->assertForbidden();
        $this->actingAsStaffAt($court->facility, StaffPermission::ManagePricing);
        $this->getJson($url)->assertForbidden();
    }
}
