<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancellationPolicyController\StoreRequest;
use App\Http\Requests\CancellationPolicyController\UpdateRequest;
use App\Http\Resources\CancellationPolicyResource;
use App\Models\CancellationPolicy;
use App\Models\Facility;
use App\Services\CancellationPolicyService;
use Illuminate\Http\JsonResponse;

/**
 * Policies are public: customers need to read them before booking.
 */
class CancellationPolicyController extends Controller
{
    public function __construct(
        protected CancellationPolicyService $cancellationPolicyService,
    ) {
    }

    public function index(Facility $facility): JsonResponse
    {
        return ApiResponse::success(
            'Cancellation policies retrieved successfully.',
            CancellationPolicyResource::collection($this->cancellationPolicyService->getByFacility($facility)),
        );
    }

    public function store(StoreRequest $request, Facility $facility): JsonResponse
    {
        $policy = $this->cancellationPolicyService->create($facility, $request->validated());

        return ApiResponse::success('Cancellation policy created successfully.', new CancellationPolicyResource($policy), 201);
    }

    public function show(Facility $facility, CancellationPolicy $cancellationPolicy): JsonResponse
    {
        return ApiResponse::success(
            'Cancellation policy retrieved successfully.',
            new CancellationPolicyResource($cancellationPolicy->load('rules')),
        );
    }

    public function update(UpdateRequest $request, Facility $facility, CancellationPolicy $cancellationPolicy): JsonResponse
    {
        $policy = $this->cancellationPolicyService->update($cancellationPolicy, $request->validated());

        return ApiResponse::success('Cancellation policy updated successfully.', new CancellationPolicyResource($policy));
    }

    public function destroy(Facility $facility, CancellationPolicy $cancellationPolicy): JsonResponse
    {
        $this->authorize('managePricing', $facility);

        $this->cancellationPolicyService->delete($cancellationPolicy);

        return ApiResponse::success('Cancellation policy deleted successfully.');
    }
}
