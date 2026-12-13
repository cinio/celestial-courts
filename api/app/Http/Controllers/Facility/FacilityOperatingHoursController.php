<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Services\ActivityLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Facility\FacilityOperatingHour\StoreRequest;
use App\Http\Requests\Facility\FacilityOperatingHour\UpdateRequest;
use App\Http\Resources\FacilityOperatingHourResource;
use App\Models\Facility;
use App\Models\FacilityOperatingHour;
use App\Services\FacilityOperatingHourService;
use Illuminate\Http\JsonResponse;

class FacilityOperatingHoursController extends Controller
{
    public function __construct(
        protected FacilityOperatingHourService $facilityOperatingHourService,
    ) {
    }

    public function index(Facility $facility): JsonResponse
    {
        return ApiResponse::success(
            'Operating hours retrieved successfully.',
            FacilityOperatingHourResource::collection($this->facilityOperatingHourService->getByFacility($facility)),
        );
    }

    /**
     * Saves all seven days at once.
     */
    public function store(StoreRequest $request, Facility $facility): JsonResponse
    {
        $hours = $this->facilityOperatingHourService->upsertWeek($facility, $request->validated());
        ActivityLogger::record($facility, 'hours.updated', 'Changed the opening hours');

        return ApiResponse::success(
            'Operating hours saved successfully.',
            FacilityOperatingHourResource::collection($hours),
        );
    }

    public function show(Facility $facility, FacilityOperatingHour $operatingHour): JsonResponse
    {
        return ApiResponse::success(
            'Operating hours retrieved successfully.',
            new FacilityOperatingHourResource($operatingHour),
        );
    }

    /**
     * Change one day. Null times close it.
     */
    public function update(UpdateRequest $request, Facility $facility, FacilityOperatingHour $operatingHour): JsonResponse
    {
        $operatingHour = $this->facilityOperatingHourService->update($operatingHour, $request->validated());
        ActivityLogger::record($facility, 'hours.updated', 'Changed the opening hours', $operatingHour);

        return ApiResponse::success(
            'Operating hours updated successfully.',
            new FacilityOperatingHourResource($operatingHour),
        );
    }

    /**
     * A day without a row is closed.
     */
    public function destroy(Facility $facility, FacilityOperatingHour $operatingHour): JsonResponse
    {
        $this->authorize('manageHours', $facility);

        $this->facilityOperatingHourService->delete($operatingHour);
        ActivityLogger::record($facility, 'hours.updated', 'Changed the opening hours');

        return ApiResponse::success('Operating hours deleted successfully.');
    }
}
