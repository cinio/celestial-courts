<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One booked hour. Unique on (court_id, start_at): the database refuses a
 * second booking of the same slot even if two requests race.
 */
class BookingSlot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'booking_id',
        'court_id',
        'start_at',
    ];

    protected $casts = [
        'start_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
