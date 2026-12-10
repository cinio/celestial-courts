<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * The single source of roles. Safe to run more than once.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (UserRole::cases() as $role) {
            $model = Role::withTrashed()->updateOrCreate(
                ['slug' => $role->value],
                [
                    'name' => $role->label(),
                    'description' => $role->description(),
                ],
            );

            if ($model->trashed()) {
                $model->restore();
            }
        }
    }
}
