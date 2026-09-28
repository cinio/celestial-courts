<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Customer',
                'slug' => 'customer',
                'description' => 'Can search and book courts.',
            ],
            [
                'name' => 'Facility Owner',
                'slug' => 'facility_owner',
                'description' => 'Can manage facilities, courts, pricing, staff and earnings.',
            ],
            [
                'name' => 'Staff',
                'slug' => 'staff',
                'description' => 'Can manage facility operations based on assigned permissions.',
            ],
            [
                'name' => 'Platform Admin',
                'slug' => 'platform_admin',
                'description' => 'Can manage the entire Celestial Courts platform.',
            ],
        ];

        foreach ($roles as $role) {
            Role::create($role);
        }
    }
}
