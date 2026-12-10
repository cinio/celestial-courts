<?php

namespace App\Http\Controllers\Court;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourtScheduleRuleController\StoreRequest;
use App\Http\Requests\CourtScheduleRuleController\UpdateRequest;
use App\Http\Resources\CourtScheduleRuleResource;
use App\Models\Court;
use App\Models\CourtScheduleRule;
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

    public function show(Court $court, CourtScheduleRule $scheduleRule): JsonResponse
    {
        return ApiResponse::success(
            'Court schedule rule retrieved successfully.',
            new CourtScheduleRuleResource($scheduleRule),
        );
    }

    public function update(UpdateRequest $request, Court $court, CourtScheduleRule $scheduleRule): JsonResponse
    {
        $scheduleRule = $this->courtScheduleRuleService->update($scheduleRule, $request->validated());

        return ApiResponse::success(
            'Court schedule rule updated successfully.',
            new CourtScheduleRuleResource($scheduleRule),
        );
    }

    public function destroy(Court $court, CourtScheduleRule $scheduleRule): JsonResponse
    {
        $this->authorize('manageSchedules', $court);

        $this->courtScheduleRuleService->delete($scheduleRule);

        return ApiResponse::success('Court schedule rule deleted successfully.');
    }
}
