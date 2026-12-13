<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'phone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'deleted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // A deactivated account is signed out of the app everywhere.
        static::updated(function (User $user) {
            if ($user->wasChanged('is_active') && !$user->is_active) {
                $user->tokens()->delete();
            }
        });
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * True when the user has at least one of the given roles.
     */
    public function hasRole(UserRole|string ...$roles): bool
    {
        $slugs = array_map(
            fn (UserRole|string $role) => $role instanceof UserRole ? $role->value : $role,
            $roles,
        );

        return $this->roles->whereIn('slug', $slugs)->isNotEmpty();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    /**
     * Facility owners and staff (who aren't also customers or admins) only
     * ever see the facilities they own or work at: search, facility pages,
     * availability and booking are limited to them.
     */
    public function seesOnlyOwnFacilities(): bool
    {
        return $this->hasRole(UserRole::FacilityOwner, UserRole::FacilityStaff) && !$this->hasRole(UserRole::Admin, UserRole::Customer);
    }

    /**
     * Only active admins can sign in to the Filament admin panel at /admin.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->isAdmin();
    }

    public function assignRole(UserRole $role): void
    {
        $model = Role::where('slug', $role->value)->firstOrFail();

        $this->roles()->syncWithoutDetaching([$model->id]);
        $this->unsetRelation('roles');
    }

    public function removeRole(UserRole $role): void
    {
        $model = Role::where('slug', $role->value)->first();

        if ($model) {
            $this->roles()->detach($model->id);
            $this->unsetRelation('roles');
        }
    }

    /**
     * Validation rules for a username: 3-30 characters of lowercase letters,
     * numbers, dots, dashes and underscores (never an "@", so sign-in can tell
     * a username from an email), unique across all accounts.
     */
    public static function usernameRules(?int $ignoreUserId = null): array
    {
        return [
            'string',
            'min:3',
            'max:30',
            'regex:/^[a-z0-9._-]+$/',
            Rule::unique('users', 'username')->ignore($ignoreUserId),
        ];
    }

    /**
     * The facility owner who created this account in the app (staff accounts
     * that sign in with a username). Null for people who registered themselves.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    /**
     * Whether the given owner created this account, and so may reset its
     * password and edit its details.
     */
    public function isManagedBy(User|int|null $owner): bool
    {
        $ownerId = $owner instanceof User ? $owner->id : $owner;

        return $this->created_by !== null && (int) $this->created_by === (int) $ownerId;
    }

    public function ownedFacilities(): HasMany
    {
        return $this->hasMany(Facility::class, 'owner_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function bookingCheckins(): HasMany
    {
        return $this->hasMany(
            BookingCheckin::class,
            'checked_in_by',
        );
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function facilityStaff(): HasMany
    {
        return $this->hasMany(FacilityStaff::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
