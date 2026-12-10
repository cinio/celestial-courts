<?php

namespace App\Http\Controllers\Court;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourtScheduleRuleController\StoreRequest;
use App\Http\Resources\CourtScheduleRuleResource;
use App\Models\Court;
use App\Services\CourtScheduleRuleService;
use Illuminate\Http\JsonResponse;

class CourtScheduleRuleController extends Controller
{
    public function __construct(
        protected CourtScheduleRuleService $courtScheduleRuleService,
    ) {
    }

    public function index(Court $court): JsonResponse
    {
        return ApiResponse::success(
            'Court schedule rules retrieved successfully.',
            CourtScheduleRuleResource::collection($this->courtScheduleRuleService->getByCourt($court)),
        );
    }

    /**
     * Creates or replaces the rule for each day sent.
     */
    public function store(StoreRequest $request, Court $court): JsonResponse
    {
        $rules = $this->courtScheduleRuleService->upsert($court, $request->validated('schedules'));

        return ApiResponse::success(
            'Court schedule rules saved successfully.',
            CourtScheduleRuleResource::collection($rules),
        );
    }
}
