<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CancellationPolicy extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'facility_id',
        'name',
        'description',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'deleted_at' => 'datetime',
    ];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(CancellationPolicyRule::class)->orderByDesc('hours_before_booking');
    }

    /**
     * Refund percentage (0-100) for cancelling $hoursBefore hours before the
     * booking starts: the rule with the largest hours_before_booking that is
     * still <= $hoursBefore applies. No matching rule means no refund.
     */
    public function refundPercentageFor(float $hoursBefore): float
    {
        $rule = $this->rules
            ->sortByDesc('hours_before_booking')
            ->first(fn (CancellationPolicyRule $rule) => $rule->hours_before_booking <= $hoursBefore);

        return $rule ? (float) $rule->refund_percentage : 0.0;
    }
}
