<?php

namespace App\Enums;

/**
 * What a facility owner can let a staff member do at their facility.
 * Stored as slugs in the `permissions` table.
 */
enum StaffPermission: string
{
    /** Add, edit and remove courts. */
    case ManageCourts = 'manage-courts';

    /** Operating hours, court schedule rules and court blocks. */
    case ManageSchedules = 'manage-schedules';

    /** Court pricing rules and cancellation policies. */
    case ManagePricing = 'manage-pricing';

    public function label(): string
    {
        return match ($this) {
            self::ManageCourts => 'Manage courts',
            self::ManageSchedules => 'Manage schedules',
            self::ManagePricing => 'Manage pricing',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ManageCourts => 'Add, edit and remove courts.',
            self::ManageSchedules => 'Set operating hours, court schedule rules and court blocks.',
            self::ManagePricing => 'Set court pricing rules and cancellation policies.',
        };
    }
}
