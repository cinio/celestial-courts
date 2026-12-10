<?php

namespace Database\Seeders;

use App\Enums\StaffPermission;
use App\Models\Permission;
use Illuminate\Database\Seeder;

/**
 * The staff permission catalogue. Safe to run more than once.
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (StaffPermission::cases() as $permission) {
            Permission::ensure($permission);
        }
    }
}
