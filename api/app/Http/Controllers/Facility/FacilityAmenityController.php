<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\FacilityController\SyncAmenitiesRequest;
use App\Http\Resources\AmenityResource;
use App\Models\Facility;
use App\Services\AmenityService;
use Illuminate\Http\JsonResponse;

class FacilityAmenityController extends Controller
{
    public function __construct(
        protected AmenityService $amenityService,
    ) {
    }

    public function index(Facility $facility): JsonResponse
    {
        return ApiResponse::success(
            'Facility amenities retrieved successfully.',
            AmenityResource::collection($facility->amenities()->orderBy('name')->get()),
        );
    }

    /**
     * Replaces the facility's amenities with the given list.
     */
    public function update(SyncAmenitiesRequest $request, Facility $facility): JsonResponse
    {
        $amenities = $this->amenityService->syncForFacility($facility, $request->validated('amenity_ids'));

        return ApiResponse::success(
            'Facility amenities saved successfully.',
            AmenityResource::collection($amenities),
        );
    }
}
