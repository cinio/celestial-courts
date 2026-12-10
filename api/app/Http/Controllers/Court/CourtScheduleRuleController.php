<?php

namespace App\Http\Controllers\Court;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourtScheduleRuleController\StoreRequest;
use App\Services\CourtScheduleRuleService;

class CourtScheduleRuleController extends Controller
{
    public function __construct(CourtScheduleRuleService $courtScheduleRuleService)
    {
        $this->courtScheduleRuleService = $courtScheduleRuleService;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request)
    {
        try {
            $courtScheduelRules = $this->courtScheduleRuleService->create($request->all());

            return ApiResponse::success(
                'Court Schedule rule created successfully.',
                $courtScheduelRules,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to created court schedule rule.',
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
            $schedules = $this->courtScheduleRuleService->getByCourtId($id);
            return ApiResponse::success(
                'Success message',
                $schedules,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve data.',
                $e->getMessage(),
            );
        }
    }
}
