<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\CancellationPolicy;
use App\Models\Court;
use App\Models\CourtPricingRule;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\FacilityOperatingHour;
use App\Models\Sport;
use App\Models\User;
use App\Services\BookingService;
use App\Support\LocalTime;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Test data for trying the customer flow: real badminton and pickleball
 * venues in Cebu City, spread across the three test owners: Ramon and
 * Liza (four venues each) and the demo owner from DatabaseSeeder (one,
 * besides their Makati and Taguig facilities).
 *
 *   php artisan db:seed --class=CebuTestDataSeeder
 *
 * Venue names and street addresses are real (public listings, Dec 2026).
 * Everything else is invented test data: courts, prices, opening hours,
 * amenities, bookings and photos. The photos are drawings made by
 * database/seeders/images/make_court_images.py, not pictures of the real
 * venues. Coordinates come from the listings' plus codes
 * where they had one, otherwise they are approximate for the street/area.
 * No phone numbers or emails are set, so nothing points at the real venue.
 *
 * Safe to run again: existing rows are kept, and bookings and photos are
 * only added to venues and courts that have none.
 */
class CebuTestDataSeeder extends Seeder
{
    private const VENUES = [
        // Badminton
        [
            'name' => 'MetroSports Center',
            'owner' => 'ramon',
            'address' => 'Salinas Drive, Lahug',
            'lat' => 10.3283, 'lng' => 123.9031, // approximate
            'description' => 'Badminton courts on Salinas Drive, Lahug.',
            'courts' => ['badminton' => 4],
            'base' => ['badminton' => 300],
            'hours' => ['06:00', '22:00'],
            'amenities' => ['parking', 'showers'],
        ],
        [
            'name' => 'CentCom Badminton Court',
            'owner' => 'liza',
            'address' => 'Apas',
            'lat' => 10.335488, 'lng' => 123.901047, // plus code 8WP2+5CV
            'description' => 'Badminton courts in Apas, near IT Park.',
            'courts' => ['badminton' => 3],
            'base' => ['badminton' => 250],
            'hours' => ['07:00', '22:00'],
            'amenities' => ['parking'],
        ],
        [
            'name' => 'City Sports Club Cebu',
            'owner' => 'ramon',
            'address' => 'Cardinal Rosales Ave, Cebu Business Park',
            'lat' => 10.3185, 'lng' => 123.9060, // approximate
            'description' => 'Sports club in Cebu Business Park.',
            'courts' => ['badminton' => 4],
            'base' => ['badminton' => 350],
            'hours' => ['06:00', '22:00'],
            'amenities' => ['parking', 'wifi', 'showers'],
        ],
        // Badminton and pickleball
        [
            'name' => 'Homecourt Cebu',
            'owner' => 'liza',
            'address' => '2353 Santol St, Banawa',
            'lat' => 10.3070, 'lng' => 123.8770, // approximate
            'description' => 'Badminton and pickleball courts in Banawa.',
            'courts' => ['badminton' => 2, 'pickleball' => 2],
            'base' => ['badminton' => 280, 'pickleball' => 450],
            'hours' => ['06:00', '22:00'],
            'amenities' => ['parking', 'wifi'],
        ],
        // Pickleball
        [
            'name' => 'The Courts of Cebu',
            'owner' => 'ramon',
            'address' => 'Archbishop Reyes Ave, Banilad',
            'lat' => 10.322812, 'lng' => 123.905172, // plus code 8WF4+43F
            'description' => 'Indoor pickleball courts on Archbishop Reyes Avenue.',
            'courts' => ['pickleball' => 8],
            'base' => ['pickleball' => 550],
            'hours' => ['06:00', '23:00'],
            'amenities' => ['parking', 'wifi', 'showers'],
        ],
        [
            'name' => '88th Pickleclub',
            'owner' => 'liza',
            'address' => 'Lot 686 Gov. M. Cuenco Ave',
            'lat' => 10.3445, 'lng' => 123.9120, // approximate
            'description' => 'Outdoor pickleball courts on Gov. M. Cuenco Avenue.',
            'courts' => ['pickleball' => 2],
            'base' => ['pickleball' => 400],
            'hours' => ['06:00', '22:00'],
            'amenities' => ['parking'],
        ],
        [
            'name' => 'The Paddle House',
            'owner' => 'ramon',
            'address' => 'Katipunan Extension, Tisa',
            'lat' => 10.2950, 'lng' => 123.8640, // approximate
            'description' => 'Covered pickleball courts in Tisa.',
            'courts' => ['pickleball' => 4],
            'base' => ['pickleball' => 450],
            'hours' => ['05:00', '23:00'],
            'amenities' => ['parking', 'wifi'],
        ],
        [
            'name' => 'Superior Pickleball Court',
            'owner' => 'liza',
            'address' => 'A. Miñoza St, Talamban',
            'lat' => 10.375013, 'lng' => 123.918828, // plus code 9WG9+2G4
            'description' => 'Pickleball courts in Talamban.',
            'courts' => ['pickleball' => 3],
            'base' => ['pickleball' => 420],
            'hours' => ['06:00', '22:00'],
            'amenities' => ['parking'],
        ],
        [
            'name' => 'Pickle Pop Cebu',
            'owner' => 'demo',
            'address' => '529A Natalio B. Bacalso Ave',
            'lat' => 10.2930, 'lng' => 123.8880, // approximate
            'description' => 'Covered pickleball courts on N. Bacalso Avenue. Closed on Mondays.',
            'courts' => ['pickleball' => 2],
            'base' => ['pickleball' => 400],
            'hours' => ['08:00', '22:00'],
            'closed_days' => [1], // Monday, to try a closed day
            'amenities' => [],
        ],
    ];

    /**
     * The three test owners (invented people, password "password"). 'demo'
     * is the demo owner from DatabaseSeeder, who also keeps the Makati and
     * Taguig facilities.
     */
    public const TEST_OWNERS = [
        'demo' => ['Facility Owner', 'owner@celestialcourts.test'],
        'ramon' => ['Ramon Garcia', 'ramon.owner@celestialcourts.test'],
        'liza' => ['Liza Fernandez', 'liza.owner@celestialcourts.test'],
    ];

    public const TEST_CUSTOMERS = [
        ['Maria Santos', 'maria.santos@example.test'],
        ['Jose Reyes', 'jose.reyes@example.test'],
        ['Ana Villanueva', 'ana.villanueva@example.test'],
        ['Carlo Mendoza', 'carlo.mendoza@example.test'],
        ['Bea Lim', 'bea.lim@example.test'],
        ['Mark Dela Cruz', 'mark.delacruz@example.test'],
    ];

    public function run(BookingService $bookings): void
    {
        $this->call([RoleSeeder::class, PermissionSeeder::class]);

        $owners = array_map(fn (array $o) => $this->user($o[0], $o[1], UserRole::FacilityOwner), self::TEST_OWNERS);
        $customer = $this->user('Test Customer', 'customer@celestialcourts.test', UserRole::Customer);
        $others = array_map(fn (array $c) => $this->user($c[0], $c[1], UserRole::Customer), self::TEST_CUSTOMERS);

        $sports = [
            'badminton' => Sport::firstOrCreate(['slug' => 'badminton'], ['name' => 'Badminton', 'description' => 'Indoor badminton courts', 'is_active' => true]),
            'pickleball' => Sport::firstOrCreate(['slug' => 'pickleball'], ['name' => 'Pickleball', 'description' => 'Pickleball courts', 'is_active' => true]),
        ];
        $amenities = Amenity::whereIn('slug', ['parking', 'wifi', 'showers'])->pluck('id', 'slug');

        $tomorrow = LocalTime::now()->addDay()->toDateString();
        $dayAfter = LocalTime::now()->addDays(2)->toDateString();

        foreach (self::VENUES as $index => $venue) {
            $owner = $owners[$venue['owner']];
            $facility = $this->facility($owner, $venue);
            $facility->amenities()->syncWithoutDetaching($amenities->only($venue['amenities'])->values()->all());
            $this->hours($facility, $venue);
            $this->policy($facility);
            $this->facilityPhotos($facility);

            $courts = [];
            foreach ($venue['courts'] as $sport => $count) {
                foreach (range(1, $count) as $number) {
                    $court = Court::firstOrCreate(
                        ['facility_id' => $facility->id, 'sport_id' => $sports[$sport]->id, 'name' => ucfirst($sport) . " Court {$number}"],
                        ['court_number' => count($courts) + 1, 'is_active' => true],
                    );
                    $this->prices($court, $venue['base'][$sport]);
                    $this->courtPhoto($court, "{$facility->slug}-{$sport}-court.jpg");
                    $courts[] = $court;
                }
            }

            // Some taken slots, so availability isn't all green.
            if (!$facility->bookings()->exists()) {
                $first = $courts[0];
                $customerFor = fn (int $i) => ['user_id' => $others[($index + $i) % count($others)]->id];

                $this->tryBooking(fn () => $bookings->bookManually($owner, $first, "{$tomorrow} 18:00", "{$tomorrow} 20:00", $customerFor(0)));
                $this->tryBooking(fn () => $bookings->bookManually($owner, $first, "{$dayAfter} 19:00", "{$dayAfter} 20:00", $customerFor(1)));

                if (isset($courts[1])) {
                    $this->tryBooking(fn () => $bookings->bookManually($owner, $courts[1], "{$tomorrow} 19:00", "{$tomorrow} 21:00", $customerFor(2)));
                }

                // A walk-in guest booked by the front desk.
                $this->tryBooking(fn () => $bookings->bookManually($owner, $first, "{$tomorrow} 10:00", "{$tomorrow} 11:00", ['guest_name' => 'Walk-in guest']));
            }
        }

        $this->customerHistory($bookings, $customer, $tomorrow);
    }

    /**
     * The demo customer gets one upcoming booking (made the way the app
     * does: hold, then confirm) and one completed booking last week.
     */
    private function customerHistory(BookingService $bookings, User $customer, string $tomorrow): void
    {
        if (Booking::where('user_id', $customer->id)->exists()) {
            return;
        }

        $court = Court::whereHas('facility', fn ($q) => $q->where('slug', 'metrosports-center'))->orderBy('court_number')->firstOrFail();
        $bookings->confirm($bookings->hold($customer, $court, "{$tomorrow} 16:00", "{$tomorrow} 17:00", 'Seeded test booking'));

        $pickleball = Court::whereHas('facility', fn ($q) => $q->where('slug', 'the-courts-of-cebu'))->orderBy('court_number')->firstOrFail();
        $lastWeek = LocalTime::now()->subWeek()->toDateString();

        Booking::create([
            'booking_number' => 'CC-' . LocalTime::now()->subWeek()->format('ymd') . '-' . Str::upper(Str::random(6)),
            'user_id' => $customer->id,
            'facility_id' => $pickleball->facility_id,
            'court_id' => $pickleball->id,
            'start_at' => "{$lastWeek} 18:00",
            'end_at' => "{$lastWeek} 19:00",
            'status' => BookingStatus::Completed,
            'subtotal' => '650.00',
            'discount' => '0.00',
            'total_amount' => '650.00',
            'currency' => 'PHP',
            'price_breakdown' => [['start_at' => "{$lastWeek} 18:00", 'end_at' => "{$lastWeek} 19:00", 'price' => '650.00']],
            'cancellation_rules' => [
                ['hours_before_booking' => 24, 'refund_percentage' => 100.0],
                ['hours_before_booking' => 6, 'refund_percentage' => 50.0],
            ],
            'confirmed_at' => now()->subWeeks(2),
            'completed_at' => now()->subWeek(),
        ]);
    }

    /**
     * Skip a sample booking that can't be made (a closed day, or a time
     * that's already past when seeding late in the day).
     */
    private function tryBooking(callable $book): void
    {
        try {
            $book();
        } catch (ValidationException $e) {
            $this->command?->warn('Skipped a sample booking: ' . collect($e->errors())->flatten()->first());
        }
    }

    private function facility(User $owner, array $venue): Facility
    {
        $slug = Str::slug($venue['name']);

        $facility = Facility::firstOrCreate(['slug' => $slug], [
            'owner_id' => $owner->id,
            'name' => $venue['name'],
            'slug' => $slug,
            'description' => $venue['description'],
            'address' => $venue['address'],
            'city' => 'Cebu City',
            'province' => 'Cebu',
            'postal_code' => '6000',
            'latitude' => $venue['lat'],
            'longitude' => $venue['lng'],
            'phone' => null,
            'email' => null,
            'is_active' => true,
        ]);

        // Venues seeded before there were several test owners all belonged to
        // the demo owner: hand them to their owner when the seeder runs again.
        if ((int) $facility->owner_id !== (int) $owner->id) {
            $facility->update(['owner_id' => $owner->id]);
        }

        return $facility;
    }

    /**
     * A view of the hall (the cover) and an overview of the courts.
     */
    private function facilityPhotos(Facility $facility): void
    {
        if ($facility->images()->exists()) {
            return;
        }

        $photos = [
            ['hall', "Inside {$facility->name}"],
            ['courts', "Courts at {$facility->name}"],
        ];

        foreach ($photos as $index => [$kind, $alt]) {
            FacilityImage::create([
                'facility_id' => $facility->id,
                'image_url' => $this->storePhoto("{$facility->slug}-{$kind}.jpg", "facilities/{$facility->id}"),
                'alt_text' => $alt,
                'sort_order' => $index + 1,
                'is_primary' => $index === 0,
            ]);
        }
    }

    private function courtPhoto(Court $court, string $file): void
    {
        if ($court->image_path === null) {
            $court->forceFill(['image_path' => $this->storePhoto($file, "courts/{$court->id}")])->save();
        }
    }

    /**
     * Copy a bundled photo onto the public disk; returns its path there.
     */
    private function storePhoto(string $file, string $directory): string
    {
        return Storage::disk('public')->putFile($directory, new File(database_path("seeders/images/{$file}")));
    }

    private function hours(Facility $facility, array $venue): void
    {
        [$open, $close] = $venue['hours'];

        foreach (range(1, 7) as $day) {
            $closed = in_array($day, $venue['closed_days'] ?? [], true);

            FacilityOperatingHour::firstOrCreate(
                ['facility_id' => $facility->id, 'day_of_week' => $day],
                ['open_time' => $closed ? null : $open, 'close_time' => $closed ? null : $close, 'is_closed' => $closed],
            );
        }
    }

    /**
     * Full refund 24h+ before, half 6h+ before.
     */
    private function policy(Facility $facility): void
    {
        $policy = CancellationPolicy::firstOrCreate(
            ['facility_id' => $facility->id, 'name' => 'Standard'],
            ['description' => 'Full refund up to 24 hours before, 50% up to 6 hours before.', 'is_default' => true, 'is_active' => true],
        );

        if ($policy->wasRecentlyCreated) {
            $policy->rules()->createMany([
                ['hours_before_booking' => 24, 'refund_percentage' => 100, 'priority' => 0],
                ['hours_before_booking' => 6, 'refund_percentage' => 50, 'priority' => 1],
            ]);
        }
    }

    /**
     * Base price, +₱100 on weekday evenings (18:00-22:00), +₱50 on weekends.
     */
    private function prices(Court $court, int $base): void
    {
        $rule = fn (string $name, ?int $day, ?string $start, ?string $end, int $price) => CourtPricingRule::firstOrCreate(
            ['court_id' => $court->id, 'name' => $name, 'day_of_week' => $day],
            ['start_time' => $start, 'end_time' => $end, 'price' => $price, 'currency' => 'PHP', 'is_active' => true],
        );

        $rule('Base price', null, null, null, $base);

        foreach (range(1, 5) as $weekday) {
            $rule('Weekday evening peak', $weekday, '18:00', '22:00', $base + 100);
        }

        foreach ([6, 7] as $weekend) {
            $rule('Weekend', $weekend, null, null, $base + 50);
        }
    }

    private function user(string $name, string $email, UserRole $role): User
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
