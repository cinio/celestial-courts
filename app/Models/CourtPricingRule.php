<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourtPricingRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'court_id',
        'day_of_week',
        'start_time',
        'end_time',
        'price',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'price' => 'decimal:2',
        'deleted_at' => 'datetime',
    ];

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }
}
