<?php

namespace Database\Seeders;

use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Models\Amenity;
use App\Models\CancellationPolicy;
use App\Models\Court;
use App\Models\CourtPricingRule;
use App\Models\Facility;
use App\Models\FacilityOperatingHour;
use App\Models\FacilityStaff;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, PermissionSeeder::class]);

        // Demo users, one per role (password: "password")
        $admin = $this->demoUser('System Administrator', 'admin@celestialcourts.test', UserRole::Admin);
        $owner = $this->demoUser('Facility Owner', 'owner@celestialcourts.test', UserRole::FacilityOwner);
        $staff = $this->demoUser('Facility Staff', 'staff@celestialcourts.test', UserRole::FacilityStaff);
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
            'city' => 'Makati',
            'latitude' => 14.5547, // Makati CBD
            'longitude' => 121.0244,
        ]));
        $sportsCenter->amenities()->syncWithoutDetaching([$parking->id, $wifi->id, $showers->id]);

        $arena = Facility::firstOrCreate(['slug' => 'celestial-pickleball-arena'], Facility::factory()->raw([
            'owner_id' => $owner->id,
            'name' => 'Celestial Pickleball Arena',
            'slug' => 'celestial-pickleball-arena', // must win over the factory's random slug
            'email' => 'pickleball@celestialcourts.test',
            'city' => 'Taguig',
            'latitude' => 14.5509, // Bonifacio Global City
            'longitude' => 121.0503,
        ]));
        $arena->amenities()->syncWithoutDetaching([$parking->id, $wifi->id]);

        // Open every day 06:00-22:00, so courts have bookable slots
        foreach ([$sportsCenter, $arena] as $facility) {
            foreach (range(1, 7) as $day) {
                FacilityOperatingHour::firstOrCreate(
                    ['facility_id' => $facility->id, 'day_of_week' => $day],
                    ['open_time' => '06:00', 'close_time' => '22:00', 'is_closed' => false],
                );
            }
        }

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

        // Prices: base rate plus weekday-evening and weekend peaks
        foreach ($sportsCenter->courts as $court) {
            $this->price($court, 'Base price', null, null, null, '300.00');

            foreach (range(1, 5) as $weekday) {
                $this->price($court, 'Weekday evening peak', $weekday, '18:00', '22:00', '450.00');
            }

            foreach ([6, 7] as $weekend) {
                $this->price($court, 'Weekend', $weekend, null, null, '400.00');
            }
        }

        foreach ($arena->courts as $court) {
            $this->price($court, 'Base price', null, null, null, '350.00');
        }

        // Cancellation policy: full refund 24h+ before, half 6h+ before
        $policy = CancellationPolicy::firstOrCreate(
            ['facility_id' => $sportsCenter->id, 'name' => 'Standard'],
            ['description' => 'Full refund up to 24 hours before, 50% up to 6 hours before.', 'is_default' => true],
        );

        if ($policy->wasRecentlyCreated) {
            $policy->rules()->createMany([
                ['hours_before_booking' => 24, 'refund_percentage' => 100, 'priority' => 0],
                ['hours_before_booking' => 6, 'refund_percentage' => 50, 'priority' => 1],
            ]);
        }

        // The demo staff member runs schedules and checks players in at the sports center
        $membership = FacilityStaff::firstOrCreate(
            ['facility_id' => $sportsCenter->id, 'user_id' => $staff->id],
            ['position' => 'Front desk', 'is_active' => true],
        );
        $membership->syncPermissions([StaffPermission::ManageSchedules, StaffPermission::CheckIn]);

        // A front-desk account the owner created in the app: no email, signs in
        // with the username "frontdesk" (password: "password").
        $frontDesk = User::firstOrCreate(['username' => 'frontdesk'], [
            'name' => 'Front Desk',
            'password' => 'password',
        ]);
        $frontDesk->forceFill(['created_by' => $owner->id, 'is_active' => true])->save();
        $frontDesk->assignRole(UserRole::FacilityStaff);

        $frontDeskMembership = FacilityStaff::firstOrCreate(
            ['facility_id' => $sportsCenter->id, 'user_id' => $frontDesk->id],
            ['position' => 'Front desk', 'is_active' => true],
        );
        $frontDeskMembership->syncPermissions([StaffPermission::ManageBookings, StaffPermission::CheckIn]);

        // Cebu venues for the other two test owners, then bookings, blocks,
        // weekly bookings, staff and activity for every feature.
        $this->call([CebuTestDataSeeder::class, DemoActivitySeeder::class]);
    }

    private function price(Court $court, string $name, ?int $day, ?string $start, ?string $end, string $price): void
    {
        CourtPricingRule::firstOrCreate(
            ['court_id' => $court->id, 'name' => $name, 'day_of_week' => $day],
            ['start_time' => $start, 'end_time' => $end, 'price' => $price],
        );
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
