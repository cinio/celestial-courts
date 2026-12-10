<?php

namespace App\Models;

use App\Enums\StaffPermission;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Permission extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    /**
     * Find or create (and restore) the row for a staff permission.
     */
    public static function ensure(StaffPermission $permission): self
    {
        $model = static::withTrashed()->updateOrCreate(
            ['slug' => $permission->value],
            ['name' => $permission->label(), 'description' => $permission->description()],
        );

        if ($model->trashed()) {
            $model->restore();
        }

        return $model;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
