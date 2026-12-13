<?php

namespace App\Services;

use App\Contracts\Repositories\BookingRepositoryInterface;
use App\Enums\BookingStatus;
use App\Jobs\ExpireBookingHold;
use App\Models\Booking;
use App\Models\BookingSeries;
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
        protected ActivityLogger $activityLogger,
        protected PaymentService $paymentService,
    ) {
    }

    /**
     * A customer books a court: pending for hold_minutes, their time to pay
     * online (PaymentService). Paying confirms it; unpaid, it expires.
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
     * One week of a customer's weekly series: pending, like a single booking,
     * until the customer pays for all the weeks at once.
     */
    public function bookSeriesWeek(User $customer, Court $court, string $startAt, string $endAt, int $seriesId, ?string $notes = null): Booking
    {
        $booking = $this->create($court, $startAt, $endAt, [
            'user_id' => $customer->id,
            'series_id' => $seriesId,
            'status' => BookingStatus::Pending,
            'hold_expires_at' => now()->addMinutes((int) config('booking.hold_minutes')),
            'notes' => $notes,
        ]);

        ExpireBookingHold::dispatch($booking->id)->delay($booking->hold_expires_at);

        return $booking;
    }

    /**
     * Whether [start, end) can be booked on the court right now, and its
     * price; for previews. Returns [available, price, reason].
     *
     * @return array{0: bool, 1: float, 2: ?string}
     */
    public function quote(Court $court, string $startAt, string $endAt): array
    {
        try {
            $slots = $this->requestedSlots($court, $startAt, $endAt);
        } catch (ValidationException $e) {
            $reason = collect($e->errors())->flatten()->first();

            return [false, 0.0, $reason === 'Some of that time is no longer available.' ? 'Already taken' : 'Not open then'];
        }

        return [true, (float) collect($slots)->sum(fn (array $slot) => (float) $slot['price']), null];
    }

    /**
     * Staff book for a customer account or a walk-in guest. Confirmed at once.
     */
    public function bookManually(User $staff, Court $court, string $startAt, string $endAt, array $customer, ?string $notes = null): Booking
    {
        $booking = $this->create($court, $startAt, $endAt, [
            'user_id' => $customer['user_id'] ?? null,
            'guest_name' => $customer['guest_name'] ?? null,
            'guest_phone' => $customer['guest_phone'] ?? null,
            'booked_by' => $staff->id,
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
            'notes' => $notes,
        ]);

        $this->logBooking($booking, $staff, 'booking.created', 'Booked');

        return $booking;
    }

    /**
     * Staff confirm a booking the customer paid for at the desk instead of
     * online: recorded as a cash payment, and its online checkout closed.
     */
    public function confirm(Booking $booking, ?User $actor = null): Booking
    {
        if (!$booking->holdIsActive()) {
            throw ValidationException::withMessages([
                'booking' => [$booking->status === BookingStatus::Pending
                    ? 'This hold has expired. Please book again.'
                    : 'Only a pending booking can be confirmed.'],
            ]);
        }

        DB::transaction(function () use ($booking) {
            $booking->update([
                'status' => BookingStatus::Confirmed,
                'confirmed_at' => now(),
                'hold_expires_at' => null,
            ]);

            $this->paymentService->paidAtDesk($booking);
        });

        if ($actor) {
            $this->logBooking($booking, $actor, 'booking.confirmed', 'Paid at the desk and confirmed');
        }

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

        $wasPending = $booking->status === BookingStatus::Pending;
        $refund = match (true) {
            $byFacility => 100.0,
            $wasPending => 100.0, // nothing was paid yet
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

        if ($wasPending) {
            $this->paymentService->closeUnpaid($booking);
        } else {
            $this->paymentService->refundCancelled($booking, $refund);
        }

        $this->logBooking($booking, $actor, 'booking.cancelled', 'Cancelled', $reason ? ['reason' => $reason] : []);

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

        $this->logBooking($booking, $staff, 'booking.checked_in', 'Checked in');

        return $booking->load('checkin');
    }

    public function markNoShow(Booking $booking, ?User $actor = null): Booking
    {
        if ($booking->status !== BookingStatus::Confirmed || $booking->hoursUntilStart() > 0) {
            throw ValidationException::withMessages(['booking' => ['Only a confirmed booking that has started can be marked as a no-show.']]);
        }

        $booking->update(['status' => BookingStatus::NoShow]);

        if ($actor) {
            $this->logBooking($booking, $actor, 'booking.no_show', 'Marked as a no-show:');
        }

        return $booking;
    }

    /**
     * Expire a pending booking whose hold has lapsed. Returns whether it did.
     */
    public function expireIfLapsed(Booking $booking): bool
    {
        $expired = DB::transaction(function () use ($booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->first();

            if (!$booking
                || $booking->status !== BookingStatus::Pending
                || $booking->hold_expires_at === null
                || $booking->hold_expires_at->isFuture()) {
                return false;
            }

            $booking->update(['status' => BookingStatus::Expired]);
            $booking->slots()->delete();

            // A weekly booking none of whose weeks was paid for is over.
            if ($booking->series_id && !Booking::where('series_id', $booking->series_id)
                ->whereNotIn('status', [BookingStatus::Expired->value, BookingStatus::Cancelled->value])
                ->exists()) {
                BookingSeries::whereKey($booking->series_id)
                    ->where('status', BookingSeries::ACTIVE)
                    ->update(['status' => BookingSeries::EXPIRED]);
            }

            return true;
        });

        if ($expired) {
            $this->paymentService->closeUnpaid($booking->refresh());
        }

        return $expired;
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
     * "Confirmed Court 2 for Ana Cruz, Mon Jan 6, 6:00–8:00 PM (CC-261206-ABC123)".
     * The logger skips customers acting on their own bookings.
     */
    private function logBooking(Booking $booking, User $actor, string $action, string $verb, array $properties = []): void
    {
        $booking->loadMissing(['court', 'user']);
        $customer = $booking->user?->name ?? $booking->guest_name ?? 'a guest';

        $this->activityLogger->log(
            $booking->facility_id,
            $actor,
            $action,
            sprintf('%s %s for %s, %s (%s)', $verb, $booking->court?->name ?? 'a court', $customer, ActivityLogger::timeRange($booking->start_at, $booking->end_at), $booking->booking_number),
            $booking,
            $properties,
        );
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
