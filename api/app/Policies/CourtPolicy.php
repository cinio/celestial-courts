<?php

namespace App\Policies;

use App\Models\Court;
use App\Models\User;

/**
 * A court's permissions come from its facility (see FacilityPolicy).
 */
class CourtPolicy
{
    public function view(User $user, Court $court): bool
    {
        return true;
    }

    public function update(User $user, Court $court): bool
    {
        return $user->can('manageCourts', $court->facility);
    }

    public function delete(User $user, Court $court): bool
    {
        return $user->can('manageCourts', $court->facility);
    }

    /** Schedule rules and blocks. */
    public function manageSchedules(User $user, Court $court): bool
    {
        return $user->can('manageSchedules', $court->facility);
    }

    /** Pricing rules. */
    public function managePricing(User $user, Court $court): bool
    {
        return $user->can('managePricing', $court->facility);
    }
}
