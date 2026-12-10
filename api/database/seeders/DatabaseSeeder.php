<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Amenity;
use App\Models\Court;
use App\Models\Facility;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // Demo users, one per role (password: "password")
        $admin = $this->demoUser('System Administrator', 'admin@celestialcourts.test', UserRole::Admin);
        $owner = $this->demoUser('Facility Owner', 'owner@celestialcourts.test', UserRole::FacilityOwner);
        $this->demoUser('Facility Staff', 'staff@celestialcourts.test', UserRole::FacilityStaff);
        $this->demoUser('Test Customer', 'customer@celestialcourts.test', UserRole::Customer);

        // Sports
        $badminton = Sport::firstOrCreate(['slug' => 'badminton'], [
            'name' => 'Badminton',
            'description' => 'Indoor badminton courts',
            'is_active' => true,
        ]);

        $pickleball = Sport::firstOrCreate(['slug' => 'pickleball'], [
            'name' => 'Pickleball',
            'description' => 'Pickleball courts',
            'is_active' => true,
        ]);

        // Amenities
        $parking = Amenity::firstOrCreate(['slug' => 'parking'], [
            'name' => 'Parking',
            'description' => 'On-site parking',
        ]);

        $wifi = Amenity::firstOrCreate(['slug' => 'wifi'], [
            'name' => 'WiFi',
            'description' => 'Free WiFi',
        ]);

        $showers = Amenity::firstOrCreate(['slug' => 'showers'], [
            'name' => 'Showers',
            'description' => 'Shower facilities available',
        ]);

        // Facilities owned by the demo owner
        $sportsCenter = Facility::firstOrCreate(['slug' => 'celestial-sports-center'], Facility::factory()->raw([
            'owner_id' => $owner->id,
            'name' => 'Celestial Sports Center',
            'slug' => 'celestial-sports-center', // must win over the factory's random slug
            'email' => 'sports@celestialcourts.test',
        ]));
        $sportsCenter->amenities()->syncWithoutDetaching([$parking->id, $wifi->id, $showers->id]);

        $arena = Facility::firstOrCreate(['slug' => 'celestial-pickleball-arena'], Facility::factory()->raw([
            'owner_id' => $owner->id,
            'name' => 'Celestial Pickleball Arena',
            'slug' => 'celestial-pickleball-arena', // must win over the factory's random slug
            'email' => 'pickleball@celestialcourts.test',
        ]));
        $arena->amenities()->syncWithoutDetaching([$parking->id, $wifi->id]);

        // Courts
        foreach ([1, 2, 3] as $number) {
            Court::firstOrCreate(
                ['facility_id' => $sportsCenter->id, 'sport_id' => $badminton->id, 'name' => "Badminton Court {$number}"],
                ['court_number' => $number, 'is_active' => true],
            );
        }

        foreach ([1, 2] as $number) {
            Court::firstOrCreate(
                ['facility_id' => $arena->id, 'sport_id' => $pickleball->id, 'name' => "Pickleball Court {$number}"],
                ['court_number' => $number, 'is_active' => true],
            );
        }
    }

    private function demoUser(string $name, string $email, UserRole $role): User
    {
        $user = User::firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => 'password',
            'email_verified_at' => now(),
        ]);

        $user->assignRole($role);

        return $user;
    }
}
