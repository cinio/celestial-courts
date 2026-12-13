<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A customer's weekly booking. Each week is its own Booking (series_id).
 */
class BookingSeries extends Model
{
    public const ACTIVE = 'active';

    public const CANCELLED = 'cancelled';

    /** Never paid: every week's time to pay ran out. */
    public const EXPIRED = 'expired';

    protected $table = 'booking_series';

    protected $fillable = [
        'user_id',
        'facility_id',
        'court_id',
        'day_of_week',
        'start_time',
        'end_time',
        'starts_on',
        'weeks',
        'status',
        'notes',
        'cancelled_at',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'weeks' => 'integer',
        'starts_on' => 'date',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /** The latest payment for all the weeks. */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class, 'series_id')->latestOfMany();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'series_id')->orderBy('start_at');
    }
}
