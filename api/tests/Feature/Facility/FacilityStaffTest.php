<?php

namespace Tests\Feature\Facility;

use App\Enums\StaffPermission;
use App\Models\Court;
use App\Models\FacilityStaff;
use App\Models\Sport;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilityStaffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_permission_catalogue_lists_what_owners_can_grant(): void
    {
        $this->actingAsOwner();

        $this->getJson('/api/staff-permissions')
            ->assertOk()
            ->assertJsonCount(count(StaffPermission::cases()), 'data')
            ->assertJsonPath('data.0.slug', 'manage-courts');
    }

    public function test_owner_can_add_staff_by_email(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $person = User::factory()->customer()->create(['email' => 'ana@example.com']);

        $this->postJson("/api/facilities/{$facility->id}/staff", [
            'email' => 'ana@example.com',
            'position' => 'Front desk',
            'permissions' => ['manage-schedules', 'manage-courts'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.email', 'ana@example.com')
            ->assertJsonPath('data.position', 'Front desk')
            ->assertJsonPath('data.permissions', ['manage-courts', 'manage-schedules']);

        $this->assertTrue($person->fresh()->hasRole('facility-staff'));
        $this->assertTrue($person->fresh()->hasRole('customer'), 'keeps their existing roles');
    }

    public function test_adding_staff_validates_the_person(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $url = "/api/facilities/{$facility->id}/staff";

        $this->postJson($url, ['email' => 'nobody@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->postJson($url, ['email' => $owner->email])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $existing = FacilityStaff::factory()->for($facility)->create();
        $this->postJson($url, ['email' => $existing->user->email])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->postJson($url, ['email' => User::factory()->create()->email, 'permissions' => ['fly-drones']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('permissions.0');
    }

    public function test_owner_can_update_staff_permissions_and_status(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $staff = FacilityStaff::factory()->for($facility)->withPermissions(StaffPermission::ManageCourts)->create();
        $url = "/api/facilities/{$facility->id}/staff/{$staff->id}";

        $this->putJson($url, ['permissions' => ['manage-pricing'], 'position' => 'Manager'])
            ->assertOk()
            ->assertJsonPath('data.permissions', ['manage-pricing'])
            ->assertJsonPath('data.position', 'Manager');

        $this->putJson($url, ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.permissions', ['manage-pricing']);
    }

    public function test_removing_staff_drops_the_role_once_they_work_nowhere(): void
    {
        $owner = $this->actingAsOwner();
        $facilityA = $this->facilityOwnedBy($owner);
        $facilityB = $this->facilityOwnedBy($owner);
        $staffA = FacilityStaff::factory()->for($facilityA)->create();
        $person = $staffA->user;
        $staffB = FacilityStaff::factory()->for($facilityB)->for($person)->create();

        $this->deleteJson("/api/facilities/{$facilityA->id}/staff/{$staffA->id}")->assertOk();
        $this->assertTrue($person->fresh()->hasRole('facility-staff'), 'still staff at B');

        $this->deleteJson("/api/facilities/{$facilityB->id}/staff/{$staffB->id}")->assertOk();
        $this->assertFalse($person->fresh()->hasRole('facility-staff'));
        $this->assertSoftDeleted($staffB);
    }

    public function test_removed_staff_can_be_added_again(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner);
        $staff = FacilityStaff::factory()->for($facility)->create();

        $this->deleteJson("/api/facilities/{$facility->id}/staff/{$staff->id}")->assertOk();

        $this->postJson("/api/facilities/{$facility->id}/staff", ['email' => $staff->user->email, 'permissions' => ['manage-courts']])
            ->assertCreated()
            ->assertJsonPath('data.id', $staff->id)
            ->assertJsonPath('data.permissions', ['manage-courts']);
    }

    public function test_only_the_owner_manages_or_sees_staff(): void
    {
        $facility = $this->someoneElsesFacility();
        $staff = FacilityStaff::factory()->for($facility)->create();
        $url = "/api/facilities/{$facility->id}/staff";

        foreach ([
            fn () => $this->actingAsOwner(),
            fn () => $this->actingAsCustomer(),
            fn () => $this->actingAsStaffAt($facility, ...StaffPermission::cases()),
        ] as $signIn) {
            $signIn();

            $this->getJson($url)->assertForbidden();
            $this->getJson("{$url}/{$staff->id}")->assertForbidden();
            $this->postJson($url, ['email' => User::factory()->create()->email])->assertForbidden();
            $this->putJson("{$url}/{$staff->id}", ['position' => 'Boss'])->assertForbidden();
            $this->deleteJson("{$url}/{$staff->id}")->assertForbidden();
        }
    }

    public function test_staff_permissions_control_what_they_can_manage(): void
    {
        $facility = $this->someoneElsesFacility();
        $court = Court::factory()->for($facility)->create();
        $sport = Sport::factory()->create();
        $week = collect(range(1, 7))->map(fn ($d) => ['day_of_week' => $d, 'open_time' => '08:00', 'close_time' => '20:00'])->all();

        $this->actingAsStaffAt($facility, StaffPermission::ManageCourts);
        $this->postJson("/api/facilities/{$facility->id}/courts", ['sport_id' => $sport->id, 'name' => 'Staff Court'])->assertCreated();
        $this->putJson("/api/courts/{$court->id}", ['sport_id' => $court->sport_id, 'name' => 'Renamed'])->assertOk();
        $this->postJson("/api/facilities/{$facility->id}/operating-hours", $week)->assertForbidden();
        $this->putJson("/api/facilities/{$facility->id}", ['name' => 'Hijack'])->assertForbidden();

        // Opening hours are the owner's, even for staff who manage schedules.
        $this->actingAsStaffAt($facility, StaffPermission::ManageSchedules);
        $this->postJson("/api/facilities/{$facility->id}/operating-hours", $week)->assertForbidden();
        $this->postJson("/api/courts/{$court->id}/schedule-rules", ['schedules' => [['day_of_week' => 1, 'start_time' => '08:00', 'end_time' => '20:00']]])->assertOk();
        $this->postJson("/api/facilities/{$facility->id}/courts", ['sport_id' => $sport->id, 'name' => 'Nope'])->assertForbidden();
        $this->deleteJson("/api/courts/{$court->id}")->assertForbidden();
    }

    public function test_inactive_staff_lose_their_permissions(): void
    {
        $facility = $this->someoneElsesFacility();
        $staff = FacilityStaff::factory()->for($facility)->withPermissions(StaffPermission::ManageCourts)->create(['is_active' => false]);
        $this->actingAsUser($staff->user);

        $this->postJson("/api/facilities/{$facility->id}/courts", ['sport_id' => Sport::factory()->create()->id, 'name' => 'X'])
            ->assertForbidden();
    }

    public function test_staff_permissions_only_apply_at_their_own_facility(): void
    {
        $facility = $this->someoneElsesFacility();
        $elsewhere = $this->someoneElsesFacility();
        $this->actingAsStaffAt($facility, StaffPermission::ManageCourts);

        $this->postJson("/api/facilities/{$elsewhere->id}/courts", ['sport_id' => Sport::factory()->create()->id, 'name' => 'X'])
            ->assertForbidden();
    }

    public function test_mine_includes_facilities_where_the_user_is_staff(): void
    {
        $facility = $this->someoneElsesFacility();
        $this->someoneElsesFacility();
        $this->actingAsStaffAt($facility);

        $this->getJson('/api/facilities?mine=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $facility->id);
    }

    public function test_mine_shows_the_members_role_and_permissions(): void
    {
        $owner = User::factory()->facilityOwner()->create();
        $facility = $this->facilityOwnedBy($owner, ['name' => 'A Courts']);
        $staff = $this->actingAsStaffAt($facility, StaffPermission::CheckIn);
        $ownFacility = $this->facilityOwnedBy($staff, ['name' => 'B Courts']);

        $this->getJson('/api/facilities?mine=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $facility->id)
            ->assertJsonPath('data.0.membership', ['role' => 'staff', 'permissions' => ['check-in']])
            ->assertJsonPath('data.1.id', $ownFacility->id)
            ->assertJsonPath('data.1.membership.role', 'owner')
            ->assertJsonCount(count(StaffPermission::cases()), 'data.1.membership.permissions');

        $this->getJson('/api/facilities')->assertJsonMissingPath('data.0.membership');
    }
}
