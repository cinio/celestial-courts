<?php

namespace App\Http\Controllers\Court;

use App\Helpers\ApiResponse;
use App\Services\ActivityLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourtPricingRuleController\StoreRequest;
use App\Http\Requests\CourtPricingRuleController\UpdateRequest;
use App\Http\Resources\CourtPricingRuleResource;
use App\Models\Court;
use App\Models\CourtPricingRule;
use App\Services\CourtPricingRuleService;
use Illuminate\Http\JsonResponse;

/**
 * Prices are public: anyone signed in can read them.
 */
class CourtPricingRuleController extends Controller
{
    public function __construct(
        protected CourtPricingRuleService $courtPricingRuleService,
    ) {
    }

    public function index(Court $court): JsonResponse
    {
        return ApiResponse::success(
            'Court pricing rules retrieved successfully.',
            CourtPricingRuleResource::collection($this->courtPricingRuleService->getByCourt($court)),
        );
    }

    public function store(StoreRequest $request, Court $court): JsonResponse
    {
        $rule = $this->courtPricingRuleService->create($court, $request->validated());
        ActivityLogger::record($court->facility_id, 'pricing.created', "Added price \"{$rule->name}\" ₱{$rule->price} on {$court->name}", $rule);

        return ApiResponse::success('Court pricing rule created successfully.', new CourtPricingRuleResource($rule), 201);
    }

    public function show(Court $court, CourtPricingRule $pricingRule): JsonResponse
    {
        return ApiResponse::success('Court pricing rule retrieved successfully.', new CourtPricingRuleResource($pricingRule));
    }

    public function update(UpdateRequest $request, Court $court, CourtPricingRule $pricingRule): JsonResponse
    {
        $pricingRule = $this->courtPricingRuleService->update($pricingRule, $request->validated());
        ActivityLogger::record($court->facility_id, 'pricing.updated', "Changed price \"{$pricingRule->name}\" to ₱{$pricingRule->price} on {$court->name}", $pricingRule);

        return ApiResponse::success('Court pricing rule updated successfully.', new CourtPricingRuleResource($pricingRule));
    }

    public function destroy(Court $court, CourtPricingRule $pricingRule): JsonResponse
    {
        $this->authorize('managePricing', $court);

        $this->courtPricingRuleService->delete($pricingRule);
        ActivityLogger::record($court->facility_id, 'pricing.deleted', "Removed price \"{$pricingRule->name}\" from {$court->name}", $pricingRule);

        return ApiResponse::success('Court pricing rule deleted successfully.');
    }
}
