<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Support\LocalTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * start_at / end_at are facility-local wall-clock times (see LocalTime);
 * the other timestamps are real instants (UTC).
 */
class Booking extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'booking_number',
        'series_id',
        'user_id',
        'booked_by',
        'guest_name',
        'guest_phone',
        'facility_id',
        'court_id',
        'cancellation_policy_id',
        'cancellation_rules',
        'start_at',
        'end_at',
        'subtotal',
        'discount',
        'total_amount',
        'price_breakdown',
        'currency',
        'status',
        'hold_expires_at',
        'confirmed_at',
        'completed_at',
        'notes',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'refund_percentage',
    ];

    protected $casts = [
        'status' => BookingStatus::class,
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'price_breakdown' => 'array',
        'cancellation_rules' => 'array',
        'refund_percentage' => 'decimal:2',
        'hold_expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function cancellationPolicy(): BelongsTo
    {
        return $this->belongsTo(CancellationPolicy::class);
    }

    /** The latest online payment for this booking on its own. */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /** The latest online payment for this booking's weekly series (all weeks at once). */
    public function seriesPayment(): HasOne
    {
        return $this->hasOne(Payment::class, 'series_id', 'series_id')->latestOfMany();
    }

    /** What paid (or is to pay) for this booking: its own payment (one booking, or a week paid at the desk), else its series'. */
    public function currentPayment(): ?Payment
    {
        return $this->payment ?? ($this->series_id ? $this->seriesPayment : null);
    }

    /**
     * The weekly series this booking belongs to, if any.
     */
    public function series(): BelongsTo
    {
        return $this->belongsTo(BookingSeries::class, 'series_id');
    }

    public function checkin(): HasOne
    {
        return $this->hasOne(BookingCheckin::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    /**
     * Bookings that take up their time: confirmed and later, plus pending
     * holds that haven't expired.
     */
    public function scopeOccupying(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::occupying())
            ->where(fn (Builder $q) => $q
                ->where('status', '!=', BookingStatus::Pending->value)
                ->orWhere('hold_expires_at', '>', now()));
    }

    public function holdIsActive(): bool
    {
        return $this->status === BookingStatus::Pending
            && $this->hold_expires_at !== null
            && $this->hold_expires_at->isFuture();
    }

    /** Hours from now (facility time) until the start; negative once started. */
    public function hoursUntilStart(): float
    {
        return LocalTime::nowAsWallClock()->diffInMinutes($this->start_at, false) / 60;
    }

    /**
     * Refund percentage from the rules copied onto the booking when it was made.
     */
    public function refundPercentageIfCancelledNow(): float
    {
        $hours = $this->hoursUntilStart();

        $rule = collect($this->cancellation_rules ?? [])
            ->sortByDesc('hours_before_booking')
            ->first(fn (array $rule) => $rule['hours_before_booking'] <= $hours);

        return $rule ? (float) $rule['refund_percentage'] : 0.0;
    }
}
