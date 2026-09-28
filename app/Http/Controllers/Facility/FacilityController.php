<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\FacilityController\StoreRequest;
use App\Http\Requests\FacilityController\UpdateRequest;
use App\Services\FacilityService;

class FacilityController extends Controller
{
    protected FacilityService $facilityService;

    public function __construct(FacilityService $facilityService)
    {
        $this->facilityService = $facilityService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            // Call the service to get all facilities
            $facilities = $this->facilityService->getAll();

            return ApiResponse::success(
                'Facilities retrieved successfully.',
                $facilities,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve facilities.',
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
            // Call the service to create a new facility
            $facility = $this->facilityService->create(
                $request->only([
                    'name',
                    'description',
                    'address',
                    'city',
                    'province',
                    'postal_code',
                    'latitude',
                    'longitude',
                    'phone',
                    'email',
                ]),
            );

            return ApiResponse::success(
                'Facility created successfully.',
                $facility,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to create facility.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            // Call the service to get the facility by ID
            $facility = $this->facilityService->getById((int) $id);

            return ApiResponse::success(
                'Facility retrieved successfully.',
                $facility,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve facility.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, int $id)
    {
        try {
            $facility = $this->facilityService->update($id, $request->only([
                'name',
                'description',
                'address',
                'city',
                'province',
                'postal_code',
                'latitude',
                'longitude',
                'phone',
                'email',
            ]));

            return ApiResponse::success(
                'Facility updated successfully.',
                $facility,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to update facility.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $this->facilityService->delete((int) $id);

            return ApiResponse::success(
                'Facility deleted successfully.',
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to delete facility.',
                $e->getMessage(),
            );
        }
    }
}
