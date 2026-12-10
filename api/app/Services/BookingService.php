<?php

namespace App\Services;

use App\Contracts\Repositories\BookingRepositoryInterface;
use App\Enums\BookingStatus;
use App\Jobs\ExpireBookingHold;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Facility;
use App\Models\User;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Making a booking (customer hold or staff manual booking):
 *  1. lock the court row, so bookings of one court are made one at a time
 *  2. expire this court's lapsed holds, freeing their slot rows
 *  3. check every requested slot is available (AvailabilityService)
 *  4. insert the booking with its price breakdown and a copy of the
 *     facility's default cancellation rules
 *  5. insert one booking_slots row per hour; the unique (court_id, start_at)
 *     index is the backstop if two requests still race (-> 409)
 */
class BookingService
{
    public function __construct(
        protected BookingRepositoryInterface $bookingRepository,
        protected AvailabilityService $availabilityService,
    ) {
    }

    /**
     * A customer holds slots for hold_minutes; they must confirm before it lapses.
     */
    public function hold(User $customer, Court $court, string $startAt, string $endAt, ?string $notes = null): Booking
    {
        $activeHolds = Booking::where('user_id', $customer->id)
            ->where('status', BookingStatus::Pending->value)
            ->where('hold_expires_at', '>', now())
            ->count();

        if ($activeHolds >= config('booking.max_active_holds')) {
            throw ValidationException::withMessages([
                'court_id' => ['You have too many unconfirmed bookings. Confirm or cancel one first.'],
            ]);
        }

        $booking = $this->create($court, $startAt, $endAt, [
            'user_id' => $customer->id,
            'status' => BookingStatus::Pending,
            'hold_expires_at' => now()->addMinutes((int) config('booking.hold_minutes')),
            'notes' => $notes,
        ]);

        ExpireBookingHold::dispatch($booking->id)->delay($booking->hold_expires_at);

        return $booking;
    }

    /**
     * Staff book for a customer account or a walk-in guest. Confirmed at once.
     */
    public function bookManually(User $staff, Court $court, string $startAt, string $endAt, array $customer, ?string $notes = null): Booking
    {
        return $this->create($court, $startAt, $endAt, [
            'user_id' => $customer['user_id'] ?? null,
            'guest_name' => $customer['guest_name'] ?? null,
            'guest_phone' => $customer['guest_phone'] ?? null,
            'booked_by' => $staff->id,
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
            'notes' => $notes,
        ]);
    }

    /**
     * Pay-at-venue confirmation. (Phase 5 replaces this with online payment.)
     */
    public function confirm(Booking $booking): Booking
    {
        if (!$booking->holdIsActive()) {
            throw ValidationException::withMessages([
                'booking' => [$booking->status === BookingStatus::Pending
                    ? 'This hold has expired. Please book again.'
                    : 'Only a pending booking can be confirmed.'],
            ]);
        }

        $booking->update([
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
            'hold_expires_at' => null,
        ]);

        return $booking;
    }

    /**
     * Customers cancel before the start and get the refund their copied
     * rules give. A facility cancelling refunds in full.
     */
    public function cancel(Booking $booking, User $actor, bool $byFacility, ?string $reason = null): Booking
    {
        if (!$booking->status->isCancellable()) {
            throw ValidationException::withMessages(['booking' => ['This booking can no longer be cancelled.']]);
        }

        if (!$byFacility && $booking->hoursUntilStart() <= 0) {
            throw ValidationException::withMessages(['booking' => ['This booking has already started.']]);
        }

        $refund = match (true) {
            $byFacility => 100.0,
            $booking->status === BookingStatus::Pending => 100.0, // nothing was committed yet
            default => $booking->refundPercentageIfCancelledNow(),
        };

        DB::transaction(function () use ($booking, $actor, $reason, $refund) {
            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $actor->id,
                'cancellation_reason' => $reason,
                'refund_percentage' => $refund,
                'hold_expires_at' => null,
            ]);

            $booking->slots()->delete();
        });

        return $booking;
    }

    public function checkIn(Booking $booking, User $staff): Booking
    {
        if ($booking->status !== BookingStatus::Confirmed) {
            throw ValidationException::withMessages(['booking' => ['Only a confirmed booking can be checked in.']]);
        }

        $now = LocalTime::nowAsWallClock();
        $opens = CarbonImmutable::parse($booking->start_at)->subMinutes((int) config('booking.check_in_opens_minutes'));

        if ($now < $opens || $now >= $booking->end_at) {
            throw ValidationException::withMessages(['booking' => [
                'Check-in opens ' . config('booking.check_in_opens_minutes') . ' minutes before the start and closes at the end.',
            ]]);
        }

        DB::transaction(function () use ($booking, $staff) {
            $booking->checkin()->create([
                'checked_in_by' => $staff->id,
                'checked_in_at' => now(),
                'method' => 'staff',
            ]);

            $booking->update(['status' => BookingStatus::CheckedIn]);
        });

        return $booking->load('checkin');
    }

    public function markNoShow(Booking $booking): Booking
    {
        if ($booking->status !== BookingStatus::Confirmed || $booking->hoursUntilStart() > 0) {
            throw ValidationException::withMessages(['booking' => ['Only a confirmed booking that has started can be marked as a no-show.']]);
        }

        $booking->update(['status' => BookingStatus::NoShow]);

        return $booking;
    }

    /**
     * Expire a pending booking whose hold has lapsed. Returns whether it did.
     */
    public function expireIfLapsed(Booking $booking): bool
    {
        return DB::transaction(function () use ($booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if (!$booking
                || $booking->status !== BookingStatus::Pending
                || $booking->hold_expires_at === null
                || $booking->hold_expires_at->isFuture()) {
                return false;
            }

            $booking->update(['status' => BookingStatus::Expired]);
            $booking->slots()->delete();

            return true;
        });
    }

    /**
     * Checked-in bookings whose time is over become completed.
     */
    public function completeFinished(): int
    {
        return Booking::where('status', BookingStatus::CheckedIn->value)
            ->where('end_at', '<=', LocalTime::nowAsWallClock())
            ->update(['status' => BookingStatus::Completed->value, 'completed_at' => now()]);
    }

    private function create(Court $court, string $startAt, string $endAt, array $attributes): Booking
    {
        try {
            return DB::transaction(function () use ($court, $startAt, $endAt, $attributes) {
                $court = Court::whereKey($court->id)->with('facility')->lockForUpdate()->firstOrFail();

                $this->expireLapsedHolds($court);

                $slots = $this->requestedSlots($court, $startAt, $endAt);
                $subtotal = collect($slots)->sum(fn (array $slot) => (float) $slot['price']);
                $policy = $court->facility->defaultCancellationPolicy()->with('rules')->first();

                /** @var Booking $booking */
                $booking = $this->bookingRepository->create([
                    ...$attributes,
                    'booking_number' => $this->newBookingNumber(),
                    'facility_id' => $court->facility_id,
                    'court_id' => $court->id,
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                    'subtotal' => $subtotal,
                    'discount' => 0,
                    'total_amount' => $subtotal,
                    'currency' => 'PHP',
                    'price_breakdown' => collect($slots)->map(fn (array $slot) => [
                        'start_at' => $slot['start_at'],
                        'end_at' => $slot['end_at'],
                        'price' => $slot['price'],
                    ])->all(),
                    'cancellation_policy_id' => $policy?->id,
                    'cancellation_rules' => $policy?->rules->map(fn ($rule) => [
                        'hours_before_booking' => $rule->hours_before_booking,
                        'refund_percentage' => (float) $rule->refund_percentage,
                    ])->values()->all() ?? [],
                ]);

                foreach ($slots as $slot) {
                    BookingSlot::create([
                        'booking_id' => $booking->id,
                        'court_id' => $court->id,
                        'start_at' => $slot['start_at'],
                    ]);
                }

                return $booking->refresh();
            });
        } catch (UniqueConstraintViolationException $e) {
            if (str_contains($e->getMessage(), 'booking_number')) {
                throw $e;
            }

            throw new ConflictHttpException('Someone just booked that time. Please pick another slot.');
        }
    }

    /**
     * The availability slots exactly covering [start, end), all available.
     *
     * @return array<int, array{start_at: string, end_at: string, available: bool, price: ?string}>
     */
    private function requestedSlots(Court $court, string $startAt, string $endAt): array
    {
        $date = CarbonImmutable::parse(substr($startAt, 0, 10));
        $slots = collect($this->availabilityService->slotsForCourt($court, $date))
            ->filter(fn (array $slot) => $slot['start_at'] >= $startAt && $slot['end_at'] <= $endAt)
            ->values();

        $coversRange = $slots->isNotEmpty()
            && $slots->first()['start_at'] === $startAt
            && $slots->last()['end_at'] === $endAt
            && $slots->every(fn (array $slot, int $i) => $i === 0 || $slots[$i - 1]['end_at'] === $slot['start_at']);

        if (!$coversRange) {
            throw ValidationException::withMessages([
                'start_at' => ['Pick whole slots from the court\'s availability for that day.'],
            ]);
        }

        if ($slots->contains('available', false)) {
            throw ValidationException::withMessages([
                'start_at' => ['Some of that time is no longer available.'],
            ]);
        }

        return $slots->all();
    }

    private function expireLapsedHolds(Court $court): void
    {
        Booking::where('court_id', $court->id)
            ->where('status', BookingStatus::Pending->value)
            ->where('hold_expires_at', '<=', now())
            ->get()
            ->each(fn (Booking $booking) => $this->expireIfLapsed($booking));
    }

    private function newBookingNumber(): string
    {
        do {
            $number = 'CC-' . LocalTime::now()->format('ymd') . '-' . Str::upper(Str::random(6));
        } while (Booking::withTrashed()->where('booking_number', $number)->exists());

        return $number;
    }

    /**
     * For manual bookings: the facility's court, or 422.
     */
    public function courtOfFacility(Facility $facility, int $courtId): Court
    {
        $court = $facility->courts()->whereKey($courtId)->first();

        if (!$court) {
            throw ValidationException::withMessages(['court_id' => ['That court is not at this facility.']]);
        }

        return $court;
    }
}
