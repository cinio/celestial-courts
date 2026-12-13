<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An online payment for one booking (booking_id), or for every week of a
 * weekly booking at once (series_id). Paid on the gateway's checkout page.
 */
class Payment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_id',
        'series_id',
        'user_id',
        'amount',
        'refunded_amount',
        'currency',
        'payment_method',
        'status',
        'provider',
        'provider_payment_id',
        'checkout_id',
        'checkout_url',
        'return_url',
        'paid_at',
        'expired_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'status' => PaymentStatus::class,
        'paid_at' => 'datetime',
        'expired_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(BookingSeries::class, 'series_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    /**
     * The bookings this pays for: the one booking, or the series' weeks.
     *
     * @return Collection<int, Booking>
     */
    public function bookings(): Collection
    {
        if ($this->series_id) {
            return Booking::where('series_id', $this->series_id)->orderBy('start_at')->get();
        }

        return Booking::whereKey($this->booking_id)->get();
    }

    /** What is still refundable. */
    public function refundable(): float
    {
        return round((float) $this->amount - (float) $this->refunded_amount, 2);
    }
}
