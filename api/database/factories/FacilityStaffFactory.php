<?php

namespace Database\Factories;

use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Models\Facility;
use App\Models\FacilityStaff;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FacilityStaff>
 */
class FacilityStaffFactory extends Factory
{
    public function definition(): array
    {
        return [
            'facility_id' => Facility::factory(),
            'user_id' => User::factory()->withRole(UserRole::FacilityStaff),
            'position' => 'Front desk',
            'is_active' => true,
        ];
    }

    public function withPermissions(StaffPermission ...$permissions): static
    {
        return $this->afterCreating(fn (FacilityStaff $staff) => $staff->syncPermissions($permissions));
    }
}
