<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Facility;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Records what owners and staff do at a facility, for the owner's activity
 * log. Only people who run the facility are logged (its owner, its staff,
 * admins); customers booking for themselves are not.
 *
 * Actions are "area.verb" strings, e.g. booking.confirmed, block.created,
 * court.updated, pricing.deleted, hours.updated, staff.added.
 */
class ActivityLogger
{
    public function log(
        Facility|int $facility,
        ?User $actor,
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
    ): ?ActivityLog {
        $actor ??= auth()->user();
        $facilityId = $facility instanceof Facility ? $facility->id : $facility;

        if (!$actor instanceof User || !$this->runsFacility($actor, $facilityId)) {
            return null;
        }

        return ActivityLog::create([
            'facility_id' => $facilityId,
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => mb_strimwidth($description, 0, 255, '…'),
            'properties' => $properties ?: null,
        ]);
    }

    /**
     * Shorthand for controllers: log as the signed-in user.
     */
    public static function record(Facility|int $facility, string $action, string $description, ?Model $subject = null, array $properties = []): ?ActivityLog
    {
        return app(self::class)->log($facility, null, $action, $description, $subject, $properties);
    }

    /**
     * "Mon Jan 6, 6:00–8:00 PM" for facility-local wall-clock times.
     */
    public static function timeRange(DateTimeInterface $start, DateTimeInterface $end): string
    {
        return $start->format('D M j, g:i') . '–' . $end->format('g:i A');
    }

    private function runsFacility(User $user, int $facilityId): bool
    {
        return $user->isAdmin()
            || Facility::whereKey($facilityId)->where('owner_id', $user->id)->exists()
            || $user->facilityStaff()->where('facility_id', $facilityId)->exists();
    }
}
