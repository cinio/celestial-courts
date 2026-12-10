<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Models\Facility;
use App\Models\FacilityStaff;
use App\Models\User;

/**
 * Admins are allowed everything by the Gate::before hook in AppServiceProvider.
 *
 * Owner only:      update (details, images, amenities), delete, manageStaff
 * Owner or staff with the matching permission:
 *   manageCourts     courts
 *   manageSchedules  operating hours, court schedule rules, court blocks
 *   managePricing    court pricing rules, cancellation policies
 *   manageBookings   manual bookings, cancelling customers' bookings
 *   checkIn          check-in, no-shows       (manage-bookings or check-in)
 *   viewBookings     the facility's bookings  (manage-bookings or check-in)
 */
class FacilityPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Facility $facility): bool
    {
        return true;
    }

    public function update(User $user, Facility $facility): bool
    {
        return $this->owns($user, $facility);
    }

    public function delete(User $user, Facility $facility): bool
    {
        return $this->owns($user, $facility);
    }

    public function manageStaff(User $user, Facility $facility): bool
    {
        return $this->owns($user, $facility);
    }

    public function manageCourts(User $user, Facility $facility): bool
    {
        return $this->owns($user, $facility)
            || $this->staffCan($user, $facility, StaffPermission::ManageCourts);
    }

    public function manageSchedules(User $user, Facility $facility): bool
    {
        return $this->owns($user, $facility)
            || $this->staffCan($user, $facility, StaffPermission::ManageSchedules);
    }

    public function managePricing(User $user, Facility $facility): bool
    {
        return $this->owns($user, $facility)
            || $this->staffCan($user, $facility, StaffPermission::ManagePricing);
    }

    public function manageBookings(User $user, Facility $facility): bool
    {
        return $this->owns($user, $facility)
            || $this->staffCan($user, $facility, StaffPermission::ManageBookings);
    }

    public function checkIn(User $user, Facility $facility): bool
    {
        return $this->owns($user, $facility)
            || $this->staffCan($user, $facility, StaffPermission::ManageBookings)
            || $this->staffCan($user, $facility, StaffPermission::CheckIn);
    }

    public function viewBookings(User $user, Facility $facility): bool
    {
        return $this->checkIn($user, $facility);
    }

    private function owns(User $user, Facility $facility): bool
    {
        return (int) $facility->owner_id === (int) $user->id;
    }

    private function staffCan(User $user, Facility $facility, StaffPermission $permission): bool
    {
        return FacilityStaff::query()
            ->where('facility_id', $facility->id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->whereHas('permissions', fn ($query) => $query->where('slug', $permission->value))
            ->exists();
    }
}
