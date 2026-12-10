<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Facility\FacilityOperatingHour\StoreRequest;
use App\Http\Resources\FacilityOperatingHourResource;
use App\Models\Facility;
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

        return ApiResponse::success(
            'Operating hours saved successfully.',
            FacilityOperatingHourResource::collection($hours),
        );
    }
}
