<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\Court;
use App\Models\Facility;
use App\Models\FacilityStaff;
use App\Models\Payment;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\BookingSeriesService;
use App\Services\BookingService;
use App\Services\FacilityBlockService;
use App\Services\PaymentService;
use App\Services\PricingService;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Test data for every owner, staff and customer feature, on top of
 * DatabaseSeeder and CebuTestDataSeeder:
 *
 * - Staff for each test owner: username accounts with different
 *   permissions, and one disabled membership.
 * - Five weeks of past bookings at every facility (completed, no-shows,
 *   cancellations, walk-ins, phone bookings by staff), so Reports,
 *   Customers and Activity have something to show.
 * - The coming week: bookings, a pending hold to confirm, court blocks
 *   (a tournament, weekly league nights, maintenance by staff).
 * - Weekly bookings: running, one cancelled, one with a week cancelled.
 *
 * Runs once: it does nothing when weekly bookings already exist. Dates are
 * relative to the day it runs.
 */
class DemoActivitySeeder extends Seeder
{
    private const HISTORY_DAYS = 35;

    /**
     * Staff the test owners created in the app (password "password"). Desk
     * staff work at one venue; ops and the manager move between several.
     * Keyed by username; 'venues' are facility slugs, 'demo' venues
     * included via the owner key in CebuTestDataSeeder::TEST_OWNERS.
     */
    private const STAFF = [
        'ramon.desk' => [
            'name' => 'Jenny Ocampo', 'owner' => 'ramon', 'position' => 'Front desk',
            'venues' => ['metrosports-center'],
            'permissions' => [StaffPermission::ManageBookings, StaffPermission::CheckIn],
        ],
        'ramon.ops' => [
            'name' => 'Dennis Uy', 'owner' => 'ramon', 'position' => 'Operations',
            'venues' => ['metrosports-center', 'city-sports-club-cebu', 'the-courts-of-cebu', 'the-paddle-house'],
            'permissions' => [StaffPermission::ManageSchedules, StaffPermission::ManageCourts, StaffPermission::ManagePricing, StaffPermission::CheckIn],
        ],
        'liza.desk' => [
            'name' => 'Rose Bautista', 'owner' => 'liza', 'position' => 'Front desk',
            'venues' => ['centcom-badminton-court'],
            'permissions' => [StaffPermission::CheckIn],
        ],
        'liza.manager' => [
            'name' => 'Allan Torres', 'owner' => 'liza', 'position' => 'Manager',
            'venues' => ['centcom-badminton-court', 'homecourt-cebu', '88th-pickleclub', 'superior-pickleball-court'],
            'permissions' => [StaffPermission::ManageBookings, StaffPermission::CheckIn, StaffPermission::ManageSchedules, StaffPermission::ManageCourts, StaffPermission::ManagePricing],
        ],
        'liza.weekend' => [
            'name' => 'Kim Navarro', 'owner' => 'liza', 'position' => 'Weekend help',
            'venues' => ['homecourt-cebu'],
            'permissions' => [StaffPermission::CheckIn],
            'disabled' => true,
        ],
        'demo.coach' => [
            'name' => 'Paul Sy', 'owner' => 'demo', 'position' => 'Coach',
            'venues' => ['pickle-pop-cebu'],
            'permissions' => [StaffPermission::ManageBookings, StaffPermission::CheckIn, StaffPermission::ManageSchedules],
        ],
    ];

    /** Walk-in guests' names (no account). */
    private const GUESTS = ['Walk-in guest', 'Jun Alcantara', 'Grace Uy', 'Tonyo Ramos', 'Lea Castillo'];

    private Collection $customers;

    private ?int $holdTurn = null;

    public function __construct(
        private BookingService $bookings,
        private BookingSeriesService $series,
        private FacilityBlockService $blocks,
        private PricingService $pricing,
        private PaymentService $payments,
    ) {
    }

    public function run(): void
    {
        if (BookingSeries::exists()) {
            $this->command?->warn('DemoActivitySeeder: weekly bookings already exist, so this data is already there. Skipped.');

            return;
        }

        mt_srand(20261212); // the same data on every fresh seed

        $owners = collect(CebuTestDataSeeder::TEST_OWNERS)->map(fn (array $o) => User::where('email', $o[1])->firstOrFail());
        $this->customers = User::whereHas('roles', fn ($q) => $q->where('slug', UserRole::Customer->value))
            ->whereNotNull('email')
            ->orderBy('id')
            ->get();

        $this->staff($owners);

        $facilities = Facility::whereIn('owner_id', $owners->pluck('id'))
            ->with(['courts.pricingRules', 'operatingHours', 'owner'])
            ->orderBy('id')
            ->get();

        foreach ($facilities as $facility) {
            $this->history($facility);
            $this->settingsHistory($facility);
        }

        // Weekly bookings first, then blocks (which skip taken times), then single bookings.
        $this->weeklyBookings();

        foreach ($facilities as $index => $facility) {
            $this->courtBlocks($facility, $index);
            $this->upcoming($facility);
        }
    }

    /**
     * Username staff accounts, created by their owner.
     */
    private function staff(Collection $owners): void
    {
        foreach (self::STAFF as $username => $member) {
            $owner = $owners[$member['owner']];
            $user = User::firstOrCreate(['username' => $username], ['name' => $member['name'], 'password' => 'password']);
            $user->forceFill(['created_by' => $owner->id, 'is_active' => true])->save();
            $user->assignRole(UserRole::FacilityStaff);

            foreach ($member['venues'] as $slug) {
                $facility = Facility::where('slug', $slug)->first();

                if (!$facility) {
                    continue;
                }

                $membership = FacilityStaff::firstOrCreate(
                    ['facility_id' => $facility->id, 'user_id' => $user->id],
                    ['position' => $member['position'], 'is_active' => empty($member['disabled'])],
                );
                $membership->syncPermissions($member['permissions']);

                $this->logAt($facility, $owner, 'staff.added', "Added {$user->name} to the staff", LocalTime::now()->subDays(self::HISTORY_DAYS + 5)->setTime(9, 0), $membership);

                if (!empty($member['disabled'])) {
                    $this->logAt($facility, $owner, 'staff.updated', "Changed {$user->name}'s staff settings", LocalTime::now()->subDays(6)->setTime(17, 30), $membership, ['fields' => ['is_active']]);
                }
            }
        }
    }

    /**
     * Past bookings, written directly (the booking service only books ahead).
     */
    private function history(Facility $facility): void
    {
        $courts = $facility->courts->where('is_active', true)->values();

        if ($courts->isEmpty()) {
            return;
        }

        $busy = $courts->count() >= 4 ? [2, 5] : [1, 3];

        foreach (range(self::HISTORY_DAYS, 1) as $daysAgo) {
            $date = LocalTime::now()->subDays($daysAgo)->startOfDay();
            [$open, $close] = $this->openHours($facility, $date);

            if ($open === null) {
                continue;
            }

            $taken = [];

            foreach (range(1, mt_rand(...$busy)) as $_) {
                $court = $courts[mt_rand(0, $courts->count() - 1)];
                $hours = mt_rand(1, 10) <= 6 ? 1 : 2;
                // Evenings are busier.
                $start = mt_rand(1, 10) <= 6 ? max($open, min(17, $close - $hours) + mt_rand(0, max(0, $close - $hours - 17))) : mt_rand($open, $close - $hours);

                if (isset($taken[$court->id]) && collect($taken[$court->id])->contains(fn (array $t) => $start < $t[1] && $start + $hours > $t[0])) {
                    continue;
                }

                $taken[$court->id][] = [$start, $start + $hours];
                $this->pastBooking($facility, $court, $date, $start, $hours);
            }
        }
    }

    private function pastBooking(Facility $facility, Court $court, CarbonImmutable $date, int $startHour, int $hours): void
    {
        $roll = mt_rand(1, 100);
        $walkIn = $roll > 92;
        $customer = $walkIn ? null : $this->pickCustomer();
        $staff = $this->deskPerson($facility);
        $bookedByStaff = $walkIn || mt_rand(1, 100) <= 25;

        $status = match (true) {
            $walkIn => BookingStatus::Completed,
            $roll <= 72 => BookingStatus::Completed,
            $roll <= 80 => BookingStatus::NoShow,
            default => BookingStatus::Cancelled,
        };

        $start = $date->setTime($startHour, 0);
        $end = $start->addHours($hours);
        $breakdown = collect(range(0, $hours - 1))->map(function (int $h) use ($court, $start) {
            $slotStart = $start->addHours($h);
            $rule = $this->pricing->ruleFor($court->pricingRules, $slotStart, $slotStart->format('H:i'));

            return ['start_at' => $slotStart->format('Y-m-d H:i'), 'end_at' => $slotStart->addHour()->format('Y-m-d H:i'), 'price' => $rule?->price ?? '300.00'];
        });
        $total = number_format($breakdown->sum(fn (array $slot) => (float) $slot['price']), 2, '.', '');
        $bookedAt = $start->subDays(mt_rand(1, 6))->setTime(mt_rand(8, 21), mt_rand(0, 59));
        $byFacility = $status === BookingStatus::Cancelled && mt_rand(1, 3) === 1;

        $booking = new Booking([
            'booking_number' => 'CC-' . $bookedAt->format('ymd') . '-' . Str::upper(Str::random(6)),
            'user_id' => $customer?->id,
            'guest_name' => $walkIn ? self::GUESTS[mt_rand(0, count(self::GUESTS) - 1)] : null,
            'guest_phone' => $walkIn ? '0917' . mt_rand(1000000, 9999999) : null,
            'booked_by' => $bookedByStaff ? $staff->id : null,
            'facility_id' => $facility->id,
            'court_id' => $court->id,
            'start_at' => $start->format('Y-m-d H:i'),
            'end_at' => $end->format('Y-m-d H:i'),
            'status' => $status,
            'subtotal' => $total,
            'discount' => '0.00',
            'total_amount' => $total,
            'currency' => 'PHP',
            'price_breakdown' => $breakdown->all(),
            'cancellation_rules' => [
                ['hours_before_booking' => 24, 'refund_percentage' => 100.0],
                ['hours_before_booking' => 6, 'refund_percentage' => 50.0],
            ],
            'confirmed_at' => $this->instant($bookedAt),
            'completed_at' => $status === BookingStatus::Completed ? $this->instant($end) : null,
            'cancelled_at' => $status === BookingStatus::Cancelled ? $this->instant($start->subHours(mt_rand(7, 40))) : null,
            'cancelled_by' => $status === BookingStatus::Cancelled ? ($byFacility ? $staff->id : $customer?->id) : null,
            'cancellation_reason' => $status === BookingStatus::Cancelled ? ($byFacility ? 'Court maintenance' : 'Change of plans') : null,
            'refund_percentage' => $status === BookingStatus::Cancelled ? 100 : null,
        ]);
        $booking->forceFill(['created_at' => $this->instant($bookedAt), 'updated_at' => $this->instant($end)])->save();

        $customerName = $customer?->name ?? $booking->guest_name;
        $what = sprintf('%s for %s, %s (%s)', $court->name, $customerName, ActivityLogger::timeRange($start, $end), $booking->booking_number);

        if ($bookedByStaff) {
            $this->logAt($facility, $staff, 'booking.created', "Booked {$what}", $bookedAt, $booking);
        }

        if ($status === BookingStatus::Completed) {
            $checkedIn = $start->subMinutes(mt_rand(0, 15));
            $booking->checkin()->create(['checked_in_by' => $staff->id, 'checked_in_at' => $this->instant($checkedIn), 'method' => 'staff']);
            $this->logAt($facility, $staff, 'booking.checked_in', "Checked in {$what}", $checkedIn, $booking);
        } elseif ($status === BookingStatus::NoShow) {
            $this->logAt($facility, $staff, 'booking.no_show', "Marked as a no-show: {$what}", $start->addMinutes(20), $booking);
        } elseif ($byFacility) {
            $this->logAt($facility, $staff, 'booking.cancelled', "Cancelled {$what}", $start->subHours(30), $booking, ['reason' => 'Court maintenance']);
        }
    }

    /**
     * A few settings changes in the activity log.
     */
    private function settingsHistory(Facility $facility): void
    {
        $owner = $facility->owner;
        $court = $facility->courts->first();
        $peak = $court?->pricingRules->firstWhere('name', 'Weekday evening peak');

        $this->logAt($facility, $owner, 'hours.updated', 'Changed the opening hours', LocalTime::now()->subDays(30)->setTime(10, 15));

        if ($court && $peak) {
            $this->logAt($facility, $owner, 'pricing.updated', "Changed price \"{$peak->name}\" to ₱{$peak->price} on {$court->name}", LocalTime::now()->subDays(18)->setTime(14, 40), $peak);
            $this->logAt($facility, $owner, 'court.updated', "Changed court {$court->name}", LocalTime::now()->subDays(12)->setTime(9, 5), $court, ['fields' => ['description']]);
        }
    }

    /**
     * Running weekly bookings, one cancelled, and one with a cancelled week.
     */
    private function weeklyBookings(): void
    {
        $customer = User::where('email', 'customer@celestialcourts.test')->firstOrFail();
        $person = fn (string $email) => User::where('email', $email)->firstOrFail();

        $this->weekly($customer, 'metrosports-center', 1, '17:00', '19:00', 6, 'Monday doubles with officemates');
        $this->weekly($customer, 'celestial-sports-center', 4, '18:00', '19:00', 4);
        $this->weekly($person('maria.santos@example.test'), 'homecourt-cebu', 2, '19:00', '21:00', 8, 'Barkada badminton night');
        $this->weekly($person('ana.villanueva@example.test'), 'the-courts-of-cebu', 4, '18:00', '20:00', 6);

        $jose = $person('jose.reyes@example.test');
        if ($series = $this->weekly($jose, 'pickle-pop-cebu', 6, '09:00', '11:00', 4)) {
            $this->series->cancel($series, $jose, false, 'Moving to another city');
        }

        if ($series = $this->weekly($person('carlo.mendoza@example.test'), 'city-sports-club-cebu', 5, '18:00', '20:00', 4)) {
            $week = $series->bookings()->orderBy('start_at')->skip(1)->first();
            $desk = User::where('username', 'ramon.desk')->first() ?? Facility::where('slug', 'city-sports-club-cebu')->first()->owner;
            $week && $this->bookings->cancel($week, $desk, true, 'Venue booked for a corporate event');
        }
    }

    /**
     * The customer paid online for a booking (or every week of a series), as
     * if through the gateway's checkout: confirms it, with a payment record.
     */
    private function paidOnline(?Booking $booking, ?BookingSeries $series = null): void
    {
        $owner = $series ? ['series_id' => $series->id] : ['booking_id' => $booking->id];
        $weeks = $series ? $series->bookings()->where('status', 'pending')->get() : collect([$booking]);
        $methods = ['gcash', 'gcash', 'gcash', 'paymaya', 'qrph', 'card'];

        $payment = Payment::create([
            ...$owner,
            'user_id' => $series?->user_id ?? $booking->user_id,
            'amount' => $weeks->sum('total_amount'),
            'currency' => 'PHP',
            'status' => PaymentStatus::Pending,
            'provider' => 'seed',
        ]);

        $this->payments->markPaid($payment, 'seed_pay_' . $payment->id, $methods[mt_rand(0, count($methods) - 1)]);
    }

    private function weekly(User $customer, string $slug, int $weekday, string $start, string $end, int $weeks, ?string $notes = null): ?BookingSeries
    {
        $court = Court::whereHas('facility', fn ($q) => $q->where('slug', $slug))->orderBy('court_number')->first();

        if (!$court) {
            return null;
        }

        $first = $this->next($weekday);

        try {
            $series = $this->series->create($customer, $court, [
                'start_at' => "{$first} {$start}",
                'end_at' => "{$first} {$end}",
                'weeks' => $weeks,
                'notes' => $notes,
                'skip_unavailable' => true,
            ])['series'];
            $this->paidOnline(null, $series);

            return $series;
        } catch (ValidationException|HttpException $e) {
            $this->command?->warn("Skipped a weekly booking at {$slug}: " . $this->reason($e));

            return null;
        }
    }

    /**
     * Every facility: league nights on court 1 every Wednesday. The first
     * facility of each owner also gets a weekend tournament on all courts,
     * and staff who manage schedules block a court for maintenance.
     */
    private function courtBlocks(Facility $facility, int $index): void
    {
        $courts = $facility->courts->where('is_active', true)->sortBy('court_number')->values();

        if ($courts->isEmpty()) {
            return;
        }

        $owner = $facility->owner;

        $this->block($facility, $owner, [
            'court_ids' => [$courts[0]->id],
            'date' => $this->next(3),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'repeat_weeks' => 6,
            'reason' => 'League night',
            'notes' => 'Cebu Smashers club, paid monthly to the owner.',
        ]);

        $firstOfOwner = Facility::where('owner_id', $owner->id)->orderBy('id')->value('id') === $facility->id;

        if ($firstOfOwner) {
            $this->block($facility, $owner, [
                'court_ids' => $courts->pluck('id')->all(),
                'date' => $this->next(6),
                'start_time' => '08:00',
                'end_time' => '12:00',
                'reason' => 'Inter-school tournament',
            ]);
        }

        $scheduler = $this->activeStaff($facility)
            ->first(fn (FacilityStaff $member) => $this->allows($member, StaffPermission::ManageSchedules));

        if ($scheduler && $courts->count() > 1) {
            $this->block($facility, $scheduler->user, [
                'court_ids' => [$courts->last()->id],
                'date' => LocalTime::now()->addDays(2)->toDateString(),
                'start_time' => '06:00',
                'end_time' => '10:00',
                'reason' => 'Net and floor maintenance',
            ]);
        }
    }

    private function block(Facility $facility, User $actor, array $data): void
    {
        try {
            $this->blocks->create($facility, $actor, [...$data, 'skip_conflicts' => true]);
        } catch (ValidationException $e) {
            $this->command?->warn("Skipped a block at {$facility->name}: " . $this->reason($e));
        }
    }

    /**
     * The next week of bookings: staff bookings for accounts and walk-ins,
     * customers' own bookings, and a hold waiting to be confirmed.
     */
    private function upcoming(Facility $facility): void
    {
        $courts = $facility->courts->where('is_active', true)->values();

        if ($courts->isEmpty()) {
            return;
        }

        $staff = $this->deskPerson($facility);

        foreach (range(0, 7) as $day) {
            $date = LocalTime::now()->addDays($day)->startOfDay();
            [$open, $close] = $this->openHours($facility, $date);

            if ($open === null) {
                continue;
            }

            $firstHour = $day === 0 ? max($open, LocalTime::now()->hour + 1) : $open;

            foreach (range(1, mt_rand(1, 3)) as $_) {
                if ($firstHour >= $close - 1) {
                    break;
                }

                $court = $courts[mt_rand(0, $courts->count() - 1)];
                $start = mt_rand($firstHour, $close - 1);
                $hours = $start + 2 <= $close && mt_rand(0, 1) ? 2 : 1;
                $from = $date->setTime($start, 0)->format('Y-m-d H:i');
                $to = $date->setTime($start + $hours, 0)->format('Y-m-d H:i');

                $this->attempt(fn () => match (mt_rand(1, 4)) {
                    1 => $this->bookings->bookManually($staff, $court, $from, $to, ['guest_name' => self::GUESTS[mt_rand(0, count(self::GUESTS) - 1)], 'guest_phone' => '0917' . mt_rand(1000000, 9999999)]),
                    2 => $this->bookings->bookManually($staff, $court, $from, $to, ['user_id' => $this->pickCustomer()->id], 'Booked by phone'),
                    default => $this->paidOnline($this->bookings->hold($this->pickCustomer(), $court, $from, $to)),
                });
            }
        }

        // A hold for staff to confirm (kept open for a few hours, not the usual 10 minutes).
        $tomorrow = LocalTime::now()->addDay()->startOfDay();
        [$open, $close] = $this->openHours($facility, $tomorrow);

        if ($open !== null) {
            $this->attempt(function () use ($courts, $tomorrow, $close) {
                $hold = $this->bookings->hold($this->holdCustomer(), $courts->first(), $tomorrow->setTime($close - 2, 0)->format('Y-m-d H:i'), $tomorrow->setTime($close - 1, 0)->format('Y-m-d H:i'), 'Will pay at the counter');
                $hold->update(['hold_expires_at' => now()->addHours(6)]);
            });
        }
    }

    /**
     * An active staff member who works the desk there, or the owner.
     */
    private function deskPerson(Facility $facility): User
    {
        $desk = $this->activeStaff($facility)
            ->filter(fn (FacilityStaff $member) => $this->allows($member, StaffPermission::ManageBookings) || $this->allows($member, StaffPermission::CheckIn))
            ->pluck('user')
            ->push($facility->owner);

        return $desk[mt_rand(0, $desk->count() - 1)];
    }

    private function activeStaff(Facility $facility): Collection
    {
        return $facility->staff()->where('is_active', true)->with(['user', 'permissions'])->orderBy('id')->get();
    }

    private function allows(FacilityStaff $member, StaffPermission $permission): bool
    {
        return $member->permissions->contains('slug', $permission->value);
    }

    /**
     * Who gets each facility's waiting hold: never the demo customer (who
     * must stay free to hold courts while testing) and, taking turns, at
     * most two per customer, below the limit of booking.max_active_holds.
     */
    private function holdCustomer(): User
    {
        $others = $this->customers->reject(fn (User $c) => $c->email === 'customer@celestialcourts.test')->values();
        $this->holdTurn = ($this->holdTurn ?? -1) + 1;

        return $others[$this->holdTurn % $others->count()];
    }

    /**
     * Regulars book more often, so Top customers has a clear order.
     */
    private function pickCustomer(): User
    {
        $weights = $this->customers->values()->map(fn (User $c, int $i) => max(1, 8 - $i * 2 + ($i % 2)));
        $roll = mt_rand(1, $weights->sum());

        foreach ($weights as $i => $weight) {
            if (($roll -= $weight) <= 0) {
                return $this->customers->values()[$i];
            }
        }

        return $this->customers->first();
    }

    /**
     * @return array{0: ?int, 1: ?int} opening and closing hour that day, or nulls when closed
     */
    private function openHours(Facility $facility, CarbonImmutable $date): array
    {
        $hours = $facility->operatingHours->firstWhere('day_of_week', $date->dayOfWeekIso);

        if (!$hours || $hours->is_closed || !$hours->open_time) {
            return [null, null];
        }

        return [(int) substr($hours->open_time, 0, 2), (int) substr($hours->close_time, 0, 2)];
    }

    /** The next date (after today) on this ISO weekday. */
    private function next(int $weekday): string
    {
        $date = LocalTime::now()->addDay();

        while ($date->dayOfWeekIso !== $weekday) {
            $date = $date->addDay();
        }

        return $date->toDateString();
    }

    private function logAt(Facility $facility, User $actor, string $action, string $description, CarbonImmutable $localTime, $subject = null, array $properties = []): void
    {
        (new ActivityLog())->forceFill([
            'facility_id' => $facility->id,
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => mb_strimwidth($description, 0, 255, '…'),
            'properties' => $properties ?: null,
            'created_at' => $this->instant($localTime),
        ])->save();
    }

    /** A facility-local wall-clock time as the instant it was. */
    private function instant(CarbonImmutable $local): CarbonImmutable
    {
        return CarbonImmutable::parse($local->format('Y-m-d H:i:s'), config('app.local_timezone'))->utc();
    }

    private function attempt(callable $book): void
    {
        try {
            $book();
        } catch (ValidationException|HttpException) {
            // Taken, closed or past: skip it.
        }
    }

    private function reason(\Throwable $e): string
    {
        return $e instanceof ValidationException ? (string) collect($e->errors())->flatten()->first() : $e->getMessage();
    }
}
