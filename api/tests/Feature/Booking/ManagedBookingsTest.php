<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Enums\StaffPermission;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBookableCourts;
use Tests\TestCase;

/**
 * GET /managed-bookings: customers' bookings at all the facilities an owner
 * or staff member runs.
 */
class ManagedBookingsTest extends TestCase
{
    use BuildsBookableCourts;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeLocalTime();
    }

    private function booking(Court $court, string $start, array $attributes = []): Booking
    {
        return Booking::factory()->for($court)->at($start)->withSlots()->create([
            'user_id' => User::factory()->customer()->create(['name' => 'Ana Reyes'])->id,
            ...$attributes,
        ]);
    }

    public function test_owner_sees_customer_bookings_at_all_their_facilities(): void
    {
        $owner = $this->actingAsOwner();
        $first = $this->bookableCourt($this->bookableFacility($owner));
        $second = $this->bookableCourt($this->bookableFacility($owner));
        $soon = $this->booking($first, '2030-06-04 10:00');
        $later = $this->booking($second, '2030-06-05 10:00');
        $this->booking($this->bookableCourt(), '2030-06-04 12:00'); // someone else's facility
        $this->booking($first, '2030-05-20 10:00', ['status' => BookingStatus::Completed]);
        $this->booking($first, '2030-06-06 10:00', ['status' => BookingStatus::Cancelled]);

        $this->getJson('/api/managed-bookings?scope=upcoming')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $soon->id)
            ->assertJsonPath('data.1.id', $later->id)
            ->assertJsonPath('data.0.customer.name', 'Ana Reyes');

        $this->getJson('/api/managed-bookings?scope=past')->assertJsonCount(1, 'data');
        $this->getJson('/api/managed-bookings?scope=cancelled')->assertJsonCount(1, 'data');
        $this->getJson("/api/managed-bookings?scope=upcoming&facility_id={$second->facility_id}")
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $later->id);
    }

    public function test_search_by_customer_or_booking_number(): void
    {
        $owner = $this->actingAsOwner();
        $court = $this->bookableCourt($this->bookableFacility($owner));
        $ana = $this->booking($court, '2030-06-04 10:00');
        $this->booking($court, '2030-06-04 12:00', ['user_id' => null, 'guest_name' => 'Ben Cruz']);

        $this->getJson('/api/managed-bookings?search=ben')->assertJsonCount(1, 'data')->assertJsonPath('data.0.customer.name', 'Ben Cruz');
        $this->getJson("/api/managed-bookings?search={$ana->booking_number}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ana->id);
    }

    public function test_staff_see_bookings_where_they_may_see_bookings(): void
    {
        $facility = $this->bookableFacility();
        $court = $this->bookableCourt($facility);
        $here = $this->booking($court, '2030-06-04 10:00');
        $this->booking($this->bookableCourt(), '2030-06-04 10:00'); // elsewhere

        foreach ([StaffPermission::CheckIn, StaffPermission::ManageBookings] as $permission) {
            $this->actingAsStaffAt($facility, $permission);
            $this->getJson('/api/managed-bookings?scope=upcoming')
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $here->id);
        }

        // Staff who only manage prices don't see bookings.
        $this->actingAsStaffAt($facility, StaffPermission::ManagePricing);
        $this->getJson('/api/managed-bookings?scope=upcoming')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_only_owners_staff_and_admins(): void
    {
        $facility = $this->bookableFacility();
        $this->booking($this->bookableCourt($facility), '2030-06-04 10:00');

        $this->actingAsCustomer();
        $this->getJson('/api/managed-bookings')->assertForbidden();

        $this->actingAsAdmin();
        $this->getJson('/api/managed-bookings')->assertOk()->assertJsonCount(1, 'data');
    }
}
