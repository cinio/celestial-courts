<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\FacilityImageController\StoreRequest;
use App\Services\FacilityImageService;
use App\Services\FacilityService;
use Illuminate\Http\Request;

class FacilityImageController extends Controller
{
    protected FacilityImageService $facilityImageService;
    protected FacilityService $facilityService;

    public function __construct(
        FacilityImageService $facilityImageService,
        FacilityService $facilityService,
    ) {
        $this->facilityImageService = $facilityImageService;
        $this->facilityService = $facilityService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            // Call the service to get all facility images
            $facilityImages = $this->facilityImageService->getAll();

            return ApiResponse::success(
                'Facility images retrieved successfully.',
                $facilityImages,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve facility images.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request)
    {
        try {
            // Call the service to upload a new facility image
            $facilityImage = $this->facilityImageService->upload(
                $request->only([
                    'id',
                    'image',
                    'alt_text',
                ]),
            );

            return ApiResponse::success(
                'Facility image uploaded successfully.',
                $facilityImage,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to upload facility image.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $facility, string $id)
    {
        try {
            $facility = $this->facilityService->getById($facility);
            $facilityImage = $this->facilityImageService->getByFacilityIdAndImageId($facility->id, $id);

            return ApiResponse::success(
                'Facility image retrieved successfully.',
                $facilityImage,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve facility image.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $facility, string $id)
    {
        try {
            $facility = $this->facilityService->getById($facility);
            $facilityImage = $this->facilityImageService->update($id, $request->only(['is_primary']));

            return ApiResponse::success(
                'Facility image updated successfully.',
                $facilityImage,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to update facility image.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $facility, string $id)
    {
        try {
            $facility = $this->facilityService->getById($facility);
            $this->facilityImageService->delete($id);

            return ApiResponse::success(
                'Facility image deleted successfully.',
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to delete facility image.',
                $e->getMessage(),
            );
        }
    }
}
