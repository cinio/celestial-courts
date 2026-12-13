<?php

namespace Tests\Feature\Facility;

use App\Enums\StaffPermission;
use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBookableCourts;
use Tests\TestCase;

/**
 * Facility owners and staff only see the facilities they own or work at:
 * search, facility pages, availability and booking. Customers and admins
 * see every facility.
 */
class ManagersSeeOwnFacilitiesTest extends TestCase
{
    use BuildsBookableCourts;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeLocalTime();
    }

    public function test_owner_search_lists_only_their_facilities_hidden_ones_included(): void
    {
        $owner = $this->actingAsOwner();
        $mine = $this->facilityOwnedBy($owner, ['name' => 'Mine']);
        $hidden = $this->facilityOwnedBy($owner, ['name' => 'Mine too', 'is_active' => false]);
        $this->someoneElsesFacility();

        $this->getJson('/api/facilities')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.1.id', $hidden->id);
    }

    public function test_owner_cannot_open_book_or_check_another_facility(): void
    {
        $this->actingAsOwner();
        $court = $this->bookableCourt();
        $facility = $court->facility;

        $this->getJson("/api/facilities/{$facility->id}")->assertForbidden();
        $this->getJson("/api/facilities/{$facility->id}/availability?date=" . self::NEXT_MONDAY)->assertForbidden();
        $this->getJson("/api/courts/{$court->id}/availability?date=" . self::NEXT_MONDAY)->assertForbidden();
        $this->postJson('/api/bookings', $this->holdPayload($court))->assertForbidden();
        $this->postJson('/api/booking-series/preview', [...$this->holdPayload($court), 'weeks' => 2])->assertForbidden();
    }

    public function test_staff_see_only_the_facilities_they_work_at(): void
    {
        $court = $this->bookableCourt();
        $workplace = $court->facility;
        $other = $this->bookableCourt();

        $this->actingAsStaffAt($workplace, StaffPermission::CheckIn);

        $this->getJson('/api/facilities')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $workplace->id);
        $this->getJson("/api/facilities/{$workplace->id}")->assertOk();
        $this->getJson("/api/facilities/{$other->facility_id}")->assertForbidden();
        $this->getJson("/api/facilities/{$other->facility_id}/availability?date=" . self::NEXT_MONDAY)->assertForbidden();
        $this->postJson('/api/bookings', $this->holdPayload($other))->assertForbidden();
    }

    public function test_a_disabled_staff_member_sees_no_facility(): void
    {
        $facility = $this->bookableFacility();
        $staff = $this->actingAsStaffAt($facility, StaffPermission::CheckIn);
        $facility->staff()->where('user_id', $staff->id)->update(['is_active' => false]);

        $this->getJson('/api/facilities')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/facilities/{$facility->id}")->assertForbidden();
    }

    public function test_customers_admins_and_owners_who_are_also_customers_see_everything(): void
    {
        $this->facilityOwnedBy($this->actingAsOwner());
        $this->someoneElsesFacility();

        $this->actingAsCustomer();
        $this->getJson('/api/facilities')->assertJsonCount(2, 'data');

        $this->actingAsAdmin();
        $this->getJson('/api/facilities')->assertJsonCount(2, 'data');

        $both = $this->actingAsOwner();
        $both->assignRole(UserRole::Customer);
        $this->actingAsUser($both->fresh());
        $this->getJson('/api/facilities')->assertJsonCount(2, 'data');
    }
}
