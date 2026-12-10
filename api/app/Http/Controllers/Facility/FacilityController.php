<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\FacilityController\StoreRequest;
use App\Http\Requests\FacilityController\UpdateRequest;
use App\Http\Resources\FacilityResource;
use App\Models\Facility;
use App\Services\FacilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FacilityController extends Controller
{
    public function __construct(
        protected FacilityService $facilityService,
    ) {
    }

    /**
     * ?mine=1 lists only the facilities the current user owns or works at.
     */
    public function index(Request $request): JsonResponse
    {
        $member = $request->boolean('mine') ? $request->user() : null;

        return ApiResponse::success(
            'Facilities retrieved successfully.',
            FacilityResource::collection($this->facilityService->getAll($member)),
        );
    }

    /**
     * Only facility owners (and admins) reach this: see the route middleware.
     */
    public function store(StoreRequest $request): JsonResponse
    {
        $facility = $this->facilityService->create($request->user(), $request->validated());

        return ApiResponse::success('Facility created successfully.', new FacilityResource($facility), 201);
    }

    public function show(Facility $facility): JsonResponse
    {
        return ApiResponse::success(
            'Facility retrieved successfully.',
            new FacilityResource($this->facilityService->loadDetails($facility)),
        );
    }

    public function update(UpdateRequest $request, Facility $facility): JsonResponse
    {
        $facility = $this->facilityService->update($facility, $request->validated());

        return ApiResponse::success('Facility updated successfully.', new FacilityResource($facility));
    }

    public function destroy(Facility $facility): JsonResponse
    {
        $this->authorize('delete', $facility);

        $this->facilityService->delete($facility);

        return ApiResponse::success('Facility deleted successfully.');
    }
}
