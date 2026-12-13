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

    /** See the facility's bookings, make manual bookings, cancel bookings, check in. */
    case ManageBookings = 'manage-bookings';

    /** See the facility's bookings, check customers in, mark no-shows. */
    case CheckIn = 'check-in';

    public function label(): string
    {
        return match ($this) {
            self::ManageCourts => 'Manage courts',
            self::ManageSchedules => 'Manage schedules',
            self::ManagePricing => 'Manage pricing',
            self::ManageBookings => 'Manage bookings',
            self::CheckIn => 'Check in customers',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ManageCourts => 'Add, edit and remove courts.',
            self::ManageSchedules => 'Set court schedule rules and block courts. (Opening hours are the owner’s.)',
            self::ManagePricing => 'Set court pricing rules and cancellation policies.',
            self::ManageBookings => 'See bookings, book walk-ins and customers’ accounts, confirm and cancel bookings, and check customers in.',
            self::CheckIn => 'See bookings, book walk-ins, check customers in, and mark no-shows.',
        };
    }
}
