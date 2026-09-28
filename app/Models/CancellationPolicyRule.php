<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CancellationPolicyRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'cancellation_policy_id',
        'hours_before_booking',
        'refund_percentage',
        'priority',
    ];

    protected $casts = [
        'hours_before_booking' => 'integer',
        'refund_percentage' => 'decimal:2',
        'priority' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function cancellationPolicy(): BelongsTo
    {
        return $this->belongsTo(CancellationPolicy::class);
    }
}
