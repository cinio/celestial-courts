<?php

namespace App\Models;

use App\Enums\StaffPermission;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FacilityStaff extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'facility_staff';

    protected $fillable = [
        'facility_id',
        'user_id',
        'position',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'deleted_at' => 'datetime',
    ];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'facility_staff_permission');
    }

    /**
     * Replace this staff member's permissions.
     *
     * @param  array<int, StaffPermission|string>  $permissions
     */
    public function syncPermissions(array $permissions): void
    {
        $ids = collect($permissions)
            ->map(fn ($p) => Permission::ensure($p instanceof StaffPermission ? $p : StaffPermission::from($p))->id)
            ->all();

        $this->permissions()->sync($ids);
        $this->unsetRelation('permissions');
    }
}
