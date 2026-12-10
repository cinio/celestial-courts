<?php

namespace App\Policies;

use App\Models\Court;
use App\Models\User;

/**
 * A court is managed by whoever manages its facility.
 *
 * `update` also covers the court's schedule rules.
 */
class CourtPolicy
{
    public function view(User $user, Court $court): bool
    {
        return true;
    }

    public function update(User $user, Court $court): bool
    {
        return (int) $court->facility->owner_id === (int) $user->id;
    }

    public function delete(User $user, Court $court): bool
    {
        return (int) $court->facility->owner_id === (int) $user->id;
    }
}
