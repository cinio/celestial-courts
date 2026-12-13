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
 *   manageSchedules  court schedule rules, court blocks
 *   manageHours      operating hours           (owner only)
 *   managePricing    court pricing rules, cancellation policies
 *   manageBookings   bookings for customer accounts, cancelling customers' bookings
 *   checkIn          check-in, no-shows, walk-in bookings (manage-bookings or check-in)
 *   viewBookings     the facility's bookings  (manage-bookings or check-in)
 */
class FacilityPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Everyone can see a facility, except that owners and staff only see
     * the ones they own or work at.
     */
    public function view(User $user, Facility $facility): bool
    {
        return !$user->seesOnlyOwnFacilities() || $facility->isRunBy($user);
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

    /**
     * Reports and the staff activity log are for the owner (and admins).
     */
    public function viewReports(User $user, Facility $facility): bool
    {
        return $this->owns($user, $facility);
    }

    public function viewActivity(User $user, Facility $facility): bool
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

    /**
     * Opening hours: the owner only (admins pass Gate::before).
     */
    public function manageHours(User $user, Facility $facility): bool
    {
        return $this->owns($user, $facility);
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
