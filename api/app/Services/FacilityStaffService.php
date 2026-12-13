<?php

namespace App\Services;

use App\Contracts\Repositories\FacilityStaffRepositoryInterface;
use App\Enums\UserRole;
use App\Models\Facility;
use App\Models\FacilityStaff;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Owners add staff in two ways: create a new account that signs in with a
 * username (no email needed), or link an existing account by its email.
 * Staff get the facility-staff role while they work at at least one facility.
 *
 * Accounts the owner created (users.created_by = the owner) are theirs to
 * manage: they can rename them, reset their password, and removing them from
 * the last facility deactivates the account. Accounts people registered
 * themselves stay under their own control.
 */
class FacilityStaffService
{
    public function __construct(
        protected FacilityStaffRepositoryInterface $facilityStaffRepository,
        protected ActivityLogger $activityLogger,
    ) {
    }

    public function getByFacility(Facility $facility): Collection
    {
        return $facility->staff()
            ->with(['user', 'permissions', 'facility'])
            ->orderBy('id')
            ->get();
    }

    public function add(Facility $facility, array $data): FacilityStaff
    {
        return DB::transaction(function () use ($facility, $data) {
            $user = isset($data['username'])
                ? $this->createAccount($facility, $data)
                : $this->findAccountByEmail($facility, $data['email']);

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

            $this->activityLogger->log($facility, null, 'staff.added', "Added {$user->name} to the staff", $staff, [
                'permissions' => $data['permissions'] ?? [],
            ]);

            return $staff->load(['user', 'permissions', 'facility']);
        });
    }

    public function update(FacilityStaff $staff, array $data): FacilityStaff
    {
        $accountFields = collect($data)->only(['name', 'username', 'phone']);

        if ($accountFields->isNotEmpty() && !$staff->user->isManagedBy($staff->facility->owner_id)) {
            throw ValidationException::withMessages([
                $accountFields->keys()->first() => ['This person manages their own account details.'],
            ]);
        }

        DB::transaction(function () use ($staff, $data, $accountFields) {
            if ($accountFields->isNotEmpty()) {
                $staff->user->update($accountFields->all());
            }

            $this->facilityStaffRepository->update($staff, collect($data)->only(['position', 'is_active'])->all());

            if (array_key_exists('permissions', $data)) {
                $staff->syncPermissions($data['permissions']);
            }
        });

        $staff->refresh()->load(['user', 'permissions', 'facility']);
        $this->activityLogger->log($staff->facility_id, null, 'staff.updated', "Changed {$staff->user->name}'s staff settings", $staff, [
            'fields' => array_keys($data),
        ]);

        return $staff;
    }

    /**
     * Set a new password on an account the facility owner created, and sign
     * that account out everywhere. Admins may reset any staff account.
     *
     * @throws AuthorizationException when the person registered the account themselves
     */
    public function resetPassword(FacilityStaff $staff, string $password, User $actingUser): void
    {
        $user = $staff->user;

        if (!$actingUser->isAdmin() && !$user->isManagedBy($staff->facility->owner_id)) {
            throw new AuthorizationException('This person manages their own password.');
        }

        DB::transaction(function () use ($user, $password) {
            $user->update(['password' => $password]);
            $user->tokens()->delete();
        });

        $this->activityLogger->log($staff->facility_id, $actingUser, 'staff.password_reset', "Reset {$user->name}'s password", $staff);
    }

    public function remove(FacilityStaff $staff): void
    {
        // Log first: once removed, a staff member no longer "runs" the facility.
        $this->activityLogger->log($staff->facility_id, null, 'staff.removed', "Removed {$staff->user->name} from the staff", $staff);

        DB::transaction(function () use ($staff) {
            $staff->permissions()->detach();
            $this->facilityStaffRepository->delete($staff);

            $user = $staff->user;
            $stillStaffSomewhere = FacilityStaff::where('user_id', $user->id)->exists();

            if ($stillStaffSomewhere) {
                return;
            }

            $user->removeRole(UserRole::FacilityStaff);

            // An account the owner made only to work here has no other use:
            // switch it off so the login stops working.
            if ($user->isManagedBy($staff->facility->owner_id)) {
                $user->forceFill(['is_active' => false])->save();
                $user->tokens()->delete();
            }
        });
    }

    private function createAccount(Facility $facility, array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
        ]);

        // The facility owner owns the account, even when an admin creates it.
        $user->forceFill(['created_by' => $facility->owner_id, 'is_active' => true])->save();

        return $user;
    }

    private function findAccountByEmail(Facility $facility, string $email): User
    {
        $user = User::where('email', $email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['No Celestial Courts account uses this email. Ask them to register first, or create a username account for them instead.'],
            ]);
        }

        if ((int) $user->id === (int) $facility->owner_id) {
            throw ValidationException::withMessages([
                'email' => ['The facility owner cannot be added as staff.'],
            ]);
        }

        return $user;
    }
}
