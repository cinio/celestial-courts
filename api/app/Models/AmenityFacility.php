<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class AmenityFacility extends Pivot
{
    use HasFactory;

    protected $table = 'amenity_facility';

    protected $fillable = [
        'amenity_id',
        'facility_id',
    ];

    protected $casts = [
        'amenity_id' => 'integer',
        'facility_id' => 'integer',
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
