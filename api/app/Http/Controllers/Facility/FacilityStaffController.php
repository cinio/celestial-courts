<?php

namespace App\Http\Controllers\Facility;

use App\Enums\StaffPermission;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\FacilityStaffController\ResetPasswordRequest;
use App\Http\Requests\FacilityStaffController\StoreRequest;
use App\Http\Requests\FacilityStaffController\UpdateRequest;
use App\Http\Resources\FacilityStaffResource;
use App\Models\Facility;
use App\Models\FacilityStaff;
use App\Services\FacilityStaffService;
use Illuminate\Http\JsonResponse;

/**
 * Only the facility owner (or an admin) manages and sees the staff list.
 */
class FacilityStaffController extends Controller
{
    public function __construct(
        protected FacilityStaffService $facilityStaffService,
    ) {
    }

    /**
     * GET /staff-permissions: what an owner can grant.
     */
    public function permissions(): JsonResponse
    {
        return ApiResponse::success(
            'Staff permissions retrieved successfully.',
            collect(StaffPermission::cases())->map(fn (StaffPermission $permission) => [
                'slug' => $permission->value,
                'name' => $permission->label(),
                'description' => $permission->description(),
            ])->values(),
        );
    }

    public function index(Facility $facility): JsonResponse
    {
        $this->authorize('manageStaff', $facility);

        return ApiResponse::success(
            'Facility staff retrieved successfully.',
            FacilityStaffResource::collection($this->facilityStaffService->getByFacility($facility)),
        );
    }

    public function store(StoreRequest $request, Facility $facility): JsonResponse
    {
        $staff = $this->facilityStaffService->add($facility, $request->validated());

        return ApiResponse::success('Staff member added successfully.', new FacilityStaffResource($staff), 201);
    }

    public function show(Facility $facility, FacilityStaff $staff): JsonResponse
    {
        $this->authorize('manageStaff', $facility);

        return ApiResponse::success(
            'Staff member retrieved successfully.',
            new FacilityStaffResource($staff->load(['user', 'permissions', 'facility'])),
        );
    }

    public function update(UpdateRequest $request, Facility $facility, FacilityStaff $staff): JsonResponse
    {
        $staff = $this->facilityStaffService->update($staff, $request->validated());

        return ApiResponse::success('Staff member updated successfully.', new FacilityStaffResource($staff));
    }

    /**
     * PUT /facilities/{facility}/staff/{staff}/password: set a new password on a
     * staff account the owner created. Signs that account out everywhere.
     */
    public function resetPassword(ResetPasswordRequest $request, Facility $facility, FacilityStaff $staff): JsonResponse
    {
        $this->facilityStaffService->resetPassword($staff, $request->validated('password'), $request->user());

        return ApiResponse::success('Password reset successfully.');
    }

    public function destroy(Facility $facility, FacilityStaff $staff): JsonResponse
    {
        $this->authorize('manageStaff', $facility);

        $this->facilityStaffService->remove($staff);

        return ApiResponse::success('Staff member removed successfully.');
    }
}
