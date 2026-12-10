<?php

namespace App\Http\Controllers\Amenity;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\AmenityController\StoreRequest;
use App\Http\Resources\AmenityResource;
use App\Models\Amenity;
use App\Services\AmenityService;
use Illuminate\Http\JsonResponse;

/**
 * The amenity catalogue. Anyone signed in can read it; only admins change
 * it (route middleware). Owners pick from it per facility.
 */
class AmenityController extends Controller
{
    public function __construct(
        protected AmenityService $amenityService,
    ) {
    }

    public function index(): JsonResponse
    {
        return ApiResponse::success(
            'Amenities retrieved successfully.',
            AmenityResource::collection($this->amenityService->getAll()),
        );
    }

    public function store(StoreRequest $request): JsonResponse
    {
        $amenity = $this->amenityService->create($request->validated());

        return ApiResponse::success('Amenity created successfully.', new AmenityResource($amenity), 201);
    }

    public function show(Amenity $amenity): JsonResponse
    {
        return ApiResponse::success('Amenity retrieved successfully.', new AmenityResource($amenity));
    }

    public function update(StoreRequest $request, Amenity $amenity): JsonResponse
    {
        $amenity = $this->amenityService->update($amenity, $request->validated());

        return ApiResponse::success('Amenity updated successfully.', new AmenityResource($amenity));
    }

    public function destroy(Amenity $amenity): JsonResponse
    {
        $this->amenityService->delete($amenity);

        return ApiResponse::success('Amenity deleted successfully.');
    }
}
