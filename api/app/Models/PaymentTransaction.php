<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Something that happened to a payment, as the gateway reported it:
 * type payment (paid / failed) or refund (processing / succeeded / failed).
 * transaction_id is the gateway's id (pay_..., ref_...).
 */
class PaymentTransaction extends Model
{
    use SoftDeletes;

    public const PAYMENT = 'payment';

    public const REFUND = 'refund';

    protected $fillable = [
        'payment_id',
        'transaction_id',
        'type',
        'status',
        'amount',
        'payload',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payload' => 'array',
        'processed_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
