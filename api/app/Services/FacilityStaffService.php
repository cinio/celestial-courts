<?php

namespace App\Services;

use App\Contracts\Repositories\FacilityStaffRepositoryInterface;
use App\Enums\UserRole;
use App\Models\Facility;
use App\Models\FacilityStaff;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Owners add staff by the email of an existing account (email invites come
 * with notifications in Phase 6). Staff get the facility-staff role while
 * they work at at least one facility.
 */
class FacilityStaffService
{
    public function __construct(
        protected FacilityStaffRepositoryInterface $facilityStaffRepository,
    ) {
    }

    public function getByFacility(Facility $facility): Collection
    {
        return $facility->staff()
            ->with(['user', 'permissions'])
            ->orderBy('id')
            ->get();
    }

    public function add(Facility $facility, array $data): FacilityStaff
    {
        $user = User::where('email', $data['email'])->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['No Celestial Courts account uses this email. Ask them to register first.'],
            ]);
        }

        if ((int) $user->id === (int) $facility->owner_id) {
            throw ValidationException::withMessages([
                'email' => ['The facility owner cannot be added as staff.'],
            ]);
        }

        return DB::transaction(function () use ($facility, $user, $data) {
            $staff = FacilityStaff::withTrashed()
                ->where('facility_id', $facility->id)
                ->where('user_id', $user->id)
                ->first();

            if ($staff && !$staff->trashed()) {
                throw ValidationException::withMessages([
                    'email' => ['This person is already on the staff.'],
                ]);
            }

            if ($staff) {
                $staff->restore();
                $staff->update(['position' => $data['position'] ?? null, 'is_active' => true]);
            } else {
                $staff = $this->facilityStaffRepository->create([
                    'facility_id' => $facility->id,
                    'user_id' => $user->id,
                    'position' => $data['position'] ?? null,
                    'is_active' => true,
                ]);
            }

            $staff->syncPermissions($data['permissions'] ?? []);
            $user->assignRole(UserRole::FacilityStaff);

            return $staff->load(['user', 'permissions']);
        });
    }

    public function update(FacilityStaff $staff, array $data): FacilityStaff
    {
        DB::transaction(function () use ($staff, $data) {
            $this->facilityStaffRepository->update($staff, collect($data)->only(['position', 'is_active'])->all());

            if (array_key_exists('permissions', $data)) {
                $staff->syncPermissions($data['permissions']);
            }
        });

        return $staff->refresh()->load(['user', 'permissions']);
    }

    public function remove(FacilityStaff $staff): void
    {
        DB::transaction(function () use ($staff) {
            $staff->permissions()->detach();
            $this->facilityStaffRepository->delete($staff);

            $user = $staff->user;
            $stillStaffSomewhere = FacilityStaff::where('user_id', $user->id)->exists();

            if (!$stillStaffSomewhere) {
                $user->removeRole(UserRole::FacilityStaff);
            }
        });
    }
}
