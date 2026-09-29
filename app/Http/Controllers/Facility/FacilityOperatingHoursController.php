<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Facility\FacilityOperatingHour\StoreRequest;
use App\Services\FacilityOperatingHourServiceService;

class FacilityOperatingHoursController extends Controller
{
    protected FacilityOperatingHourServiceService $facilityOperatingHourService;

    public function __construct(FacilityOperatingHourServiceService $facilityOperatingHourService)
    {
        $this->facilityOperatingHourService = $facilityOperatingHourService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(string $facilityId)
    {
        $operatingHours = $this->facilityOperatingHourService->getOperatingHoursByFacilityId($facilityId);
        return ApiResponse::success(
            'Operating hours retrieved successfully.',
            $operatingHours,
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request, string $facilityId)
    {
        try {
            $data = $request->all();
            $operatingHours = $this->facilityOperatingHourService->create($facilityId, $data);
            return ApiResponse::success(
                'Facility created successfully.',
                $operatingHours,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to create facility.',
                $e->getMessage(),
            );
        }
    }
}
