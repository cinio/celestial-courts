<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

class AmenityFacility extends Pivot
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'amenity_facility';

    protected $fillable = [
        'amenity_id',
        'facility_id',
    ];

    protected $casts = [
        'amenity_id' => 'integer',
        'facility_id' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function amenity(): BelongsTo
    {
        return $this->belongsTo(Amenity::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }
}
