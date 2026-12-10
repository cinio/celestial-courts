<?php

namespace App\Enums;

/**
 * The role slugs stored in the `roles` table. Use these instead of strings.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case FacilityOwner = 'facility-owner';
    case FacilityStaff = 'facility-staff';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::FacilityOwner => 'Facility Owner',
            self::FacilityStaff => 'Facility Staff',
            self::Customer => 'Customer',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Manages the entire Celestial Courts platform.',
            self::FacilityOwner => 'Manages their facilities, courts, schedules, staff and earnings.',
            self::FacilityStaff => 'Runs day-to-day operations for the facilities they are assigned to.',
            self::Customer => 'Searches for and books courts.',
        };
    }
}
