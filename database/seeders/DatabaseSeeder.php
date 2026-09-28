<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Facility;
use App\Models\Role;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Roles
        $adminRole = Role::create([
            'name' => 'Administrator',
            'slug' => 'admin',
            'description' => 'System administrator',
        ]);

        $facilityOwnerRole = Role::create([
            'name' => 'Facility Owner',
            'slug' => 'facility-owner',
            'description' => 'Facility owner',
        ]);

        $facilityStaffRole = Role::create([
            'name' => 'Facility Staff',
            'slug' => 'facility-staff',
            'description' => 'Facility staff member',
        ]);

        $customerRole = Role::create([
            'name' => 'Customer',
            'slug' => 'customer',
            'description' => 'Court booking customer',
        ]);

        // Users
        $admin = User::factory()->create([
            'name' => 'System Administrator',
            'email' => 'admin@celestialcourts.test',
            'password' => Hash::make('password'),
        ]);

        $owner = User::factory()->create([
            'name' => 'Facility Owner',
            'email' => 'owner@celestialcourts.test',
            'password' => Hash::make('password'),
        ]);

        $staff = User::factory()->create([
            'name' => 'Facility Staff',
            'email' => 'staff@celestialcourts.test',
            'password' => Hash::make('password'),
        ]);

        $customer = User::factory()->create([
            'name' => 'Test Customer',
            'email' => 'customer@celestialcourts.test',
            'password' => Hash::make('password'),
        ]);

        // Assign roles
        $admin->roles()->attach($adminRole);
        $owner->roles()->attach($facilityOwnerRole);
        $staff->roles()->attach($facilityStaffRole);
        $customer->roles()->attach($customerRole);

        // Sports
        $badminton = Sport::create([
            'name' => 'Badminton',
            'slug' => 'badminton',
            'description' => 'Indoor badminton courts',
            'is_active' => true,
        ]);

        $pickleball = Sport::create([
            'name' => 'Pickleball',
            'slug' => 'pickleball',
            'description' => 'Pickleball courts',
            'is_active' => true,
        ]);

        // Amenities
        $parking = Amenity::create([
            'name' => 'Parking',
            'slug' => 'parking',
            'description' => 'On-site parking',
            'icon' => null,
        ]);

        $wifi = Amenity::create([
            'name' => 'WiFi',
            'slug' => 'wifi',
            'description' => 'Free WiFi',
            'icon' => null,
        ]);

        $showers = Amenity::create([
            'name' => 'Showers',
            'slug' => 'showers',
            'description' => 'Shower facilities available',
            'icon' => null,
        ]);

        // Facilities
        $facility = Facility::factory()->create([
            'name' => 'Celestial Sports Center',
            'email' => 'sports@celestialcourts.test',
        ]);

        // Attach amenities
        $facility->amenities()->attach([
            $parking->id,
            $wifi->id,
            $showers->id,
        ]);

        // Create another facility
        $facility2 = Facility::factory()->create([
            'name' => 'Celestial Pickleball Arena',
            'email' => 'pickleball@celestialcourts.test',
        ]);

        $facility2->amenities()->attach([
            $parking->id,
            $wifi->id,
        ]);
    }
}
