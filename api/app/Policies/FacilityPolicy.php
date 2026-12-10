<?php

namespace App\Policies;

use App\Models\Facility;
use App\Models\User;

/**
 * Admins are allowed everything by the Gate::before hook in AppServiceProvider.
 *
 * `update` also covers the facility's images, operating hours and courts.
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
        return (int) $facility->owner_id === (int) $user->id;
    }

    public function delete(User $user, Facility $facility): bool
    {
        return (int) $facility->owner_id === (int) $user->id;
    }
}
