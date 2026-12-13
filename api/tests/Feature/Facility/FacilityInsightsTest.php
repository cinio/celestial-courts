<?php

namespace Tests\Feature\Facility;

use App\Enums\BookingStatus;
use App\Enums\StaffPermission;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBookableCourts;
use Tests\Concerns\PaysOnline;
use Tests\TestCase;

/**
 * Owner reports, the activity log, and the customer list.
 */
class FacilityInsightsTest extends TestCase
{
    use BuildsBookableCourts;
    use PaysOnline;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeLocalTime();
    }

    private function booking(Court $court, string $start, ?User $customer, array $attributes = []): Booking
    {
        return Booking::factory()->for($court)->at($start)->withSlots()->create([
            'user_id' => $customer?->id,
            ...$attributes,
        ]);
    }

    public function test_owner_sees_a_report_of_their_facility(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->bookableFacility($owner);
        $court = $this->bookableCourt($facility);
        $ana = User::factory()->customer()->create(['name' => 'Ana']);
        $this->booking($court, '2030-05-27 10:00', $ana, ['status' => BookingStatus::Completed]);
        $this->booking($court, '2030-05-28 10:00', $ana, ['status' => BookingStatus::NoShow]);
        $this->booking($court, '2030-05-29 10:00', null, ['guest_name' => 'Walk-in Ben', 'status' => BookingStatus::Completed]);
        $this->booking($court, '2030-05-30 10:00', $ana, ['status' => BookingStatus::Cancelled]);

        $response = $this->getJson("/api/facilities/{$facility->id}/reports?from=2030-05-27&to=2030-06-02")
            ->assertOk()
            ->assertJsonPath('data.summary.bookings', 3)
            ->assertJsonPath('data.summary.cancelled', 1)
            ->assertJsonPath('data.summary.no_shows', 1)
            ->assertJsonPath('data.summary.walk_ins', 1)
            ->assertJsonCount(7, 'data.by_day')
            ->assertJsonCount(1, 'data.by_court')
            ->assertJsonPath('data.top_customers.0.name', 'Ana');

        $this->assertEquals(
            (float) Booking::where('status', BookingStatus::Completed)->sum('total_amount'),
            $response->json('data.summary.revenue'),
        );
    }

    public function test_reports_and_activity_are_for_the_owner_only(): void
    {
        $facility = $this->bookableFacility();

        $this->actingAsStaffAt($facility, StaffPermission::ManageBookings, StaffPermission::ManageSchedules);
        $this->getJson("/api/facilities/{$facility->id}/reports")->assertForbidden();
        $this->getJson("/api/facilities/{$facility->id}/activity")->assertForbidden();

        $this->actingAsOwner();
        $this->getJson("/api/facilities/{$facility->id}/reports")->assertForbidden();
        $this->getJson("/api/facilities/{$facility->id}/activity")->assertForbidden();

        $this->actingAsUser($facility->owner);
        $this->getJson("/api/facilities/{$facility->id}/reports")->assertOk()->assertJsonPath('data.from', '2030-05-05');
        $this->getJson("/api/facilities/{$facility->id}/reports?from=2029-01-01&to=2030-06-01")->assertUnprocessable();
    }

    public function test_activity_records_staff_actions_but_not_customers(): void
    {
        $facility = $this->bookableFacility();
        $court = $this->bookableCourt($facility);

        $this->actingAsCustomer();
        $bookingId = $this->postJson('/api/bookings', $this->holdPayload($court))->assertCreated()->json('data.id');
        $this->payOnline($bookingId);

        $staff = $this->actingAsStaffAt($facility, StaffPermission::ManageBookings, StaffPermission::ManageSchedules);
        $this->postJson("/api/bookings/{$bookingId}/cancel", ['reason' => 'Court repair'])->assertOk();
        $this->postJson("/api/facilities/{$facility->id}/blocks", [
            'court_ids' => [$court->id], 'date' => self::NEXT_MONDAY, 'start_time' => '10:00', 'end_time' => '12:00', 'reason' => 'Repair',
        ])->assertCreated();

        $this->actingAsUser($facility->owner);
        $this->getJson("/api/facilities/{$facility->id}/activity")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.action', 'block.created')
            ->assertJsonPath('data.1.action', 'booking.cancelled')
            ->assertJsonPath('data.1.user.id', $staff->id);

        $this->getJson("/api/facilities/{$facility->id}/activity?area=booking")->assertJsonCount(1, 'data');
        $this->getJson("/api/facilities/{$facility->id}/activity?user_id={$facility->owner_id}")->assertJsonCount(0, 'data');
    }

    public function test_customer_list_groups_accounts_and_walk_ins_and_searches(): void
    {
        $facility = $this->bookableFacility();
        $court = $this->bookableCourt($facility);
        $ana = User::factory()->customer()->create(['name' => 'Ana Reyes']);
        $this->booking($court, '2030-05-27 10:00', $ana, ['status' => BookingStatus::Completed]);
        $this->booking($court, '2030-06-10 10:00', $ana);
        $this->booking($court, '2030-05-28 10:00', null, ['guest_name' => 'Ben Cruz', 'guest_phone' => '09170000000', 'status' => BookingStatus::Completed]);
        $this->booking($this->bookableCourt(), '2030-05-28 10:00', User::factory()->customer()->create());

        $this->actingAsStaffAt($facility, StaffPermission::CheckIn);
        $this->getJson("/api/facilities/{$facility->id}/customers")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Ana Reyes')
            ->assertJsonPath('data.0.bookings', 2)
            ->assertJsonPath('data.0.upcoming', 1)
            ->assertJsonPath('data.1.walk_in', true);

        $this->getJson("/api/facilities/{$facility->id}/customers?search=ben")
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Ben Cruz');

        $this->getJson("/api/facilities/{$facility->id}/bookings?customer_id={$ana->id}")->assertJsonCount(2, 'data');
        $this->getJson("/api/facilities/{$facility->id}/bookings?guest_name=Ben%20Cruz")->assertJsonCount(1, 'data');

        $this->actingAsCustomer();
        $this->getJson("/api/facilities/{$facility->id}/customers")->assertForbidden();
    }
}
