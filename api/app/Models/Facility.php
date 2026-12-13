<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Facility extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'description',
        'address',
        'city',
        'province',
        'postal_code',
        'latitude',
        'longitude',
        'phone',
        'email',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'is_active' => 'boolean',
        'deleted_at' => 'datetime',
    ];

    /**
     * Facilities $user owns or works at (an active staff membership).
     */
    public function scopeRunBy(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('owner_id', $user->id)
            ->orWhereHas('staff', fn (Builder $staff) => $staff->where('user_id', $user->id)->where('is_active', true)));
    }

    /**
     * Whether $user owns or works at this facility.
     */
    public function isRunBy(User $user): bool
    {
        return (int) $this->owner_id === (int) $user->id
            || $this->staff()->where('user_id', $user->id)->where('is_active', true)->exists();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(FacilityImage::class)->orderBy('sort_order');
    }

    /**
     * The primary image, shown on cards. At most one image is primary.
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(FacilityImage::class)->where('is_primary', true);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class);
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class);
    }

    public function operatingHours(): HasMany
    {
        return $this->hasMany(FacilityOperatingHour::class);
    }

    public function cancellationPolicies(): HasMany
    {
        return $this->hasMany(CancellationPolicy::class);
    }

    public function defaultCancellationPolicy(): HasOne
    {
        return $this->hasOne(CancellationPolicy::class)
            ->where('is_default', true)
            ->where('is_active', true);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(FacilityStaff::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
