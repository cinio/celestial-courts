<?php

namespace Tests;

use App\Enums\StaffPermission;
use App\Models\Facility;
use App\Models\FacilityStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsAdmin(): User
    {
        return $this->actingAsUser(User::factory()->admin()->create());
    }

    protected function actingAsOwner(): User
    {
        return $this->actingAsUser(User::factory()->facilityOwner()->create());
    }

    protected function actingAsCustomer(): User
    {
        return $this->actingAsUser(User::factory()->customer()->create());
    }

    /**
     * Sign in as a staff member of $facility with the given permissions.
     */
    protected function actingAsStaffAt(Facility $facility, StaffPermission ...$permissions): User
    {
        $staff = FacilityStaff::factory()
            ->for($facility)
            ->withPermissions(...$permissions)
            ->create();

        return $this->actingAsUser($staff->user);
    }

    protected function actingAsUser(User $user): User
    {
        Sanctum::actingAs($user);

        return $user;
    }

    protected function facilityOwnedBy(User $owner, array $attributes = []): Facility
    {
        return Facility::factory()->create(['owner_id' => $owner->id, ...$attributes]);
    }

    /**
     * A facility owned by a different facility owner.
     */
    protected function someoneElsesFacility(): Facility
    {
        return Facility::factory()->for(User::factory()->facilityOwner(), 'owner')->create();
    }
}
