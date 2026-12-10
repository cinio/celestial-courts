<?php

namespace App\Http\Controllers\Court;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourtBlockController\StoreRequest;
use App\Http\Resources\CourtBlockResource;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Services\CourtBlockService;
use App\Support\LocalTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Times when a court can't be booked (maintenance, private events).
 * Only people who manage the court's schedule can see them: the reason and
 * notes may be private. Customers will just see the slot as unavailable.
 */
class CourtBlockController extends Controller
{
    public function __construct(
        protected CourtBlockService $courtBlockService,
    ) {
    }

    /**
     * ?from=&to= (facility-local "Y-m-d H:i") limit the list to blocks that overlap that window.
     */
    public function index(Request $request, Court $court): JsonResponse
    {
        $this->authorize('manageSchedules', $court);

        $filters = $request->validate([
            'from' => ['nullable', 'date_format:' . LocalTime::FORMAT],
            'to' => ['nullable', 'date_format:' . LocalTime::FORMAT],
        ]);

        return ApiResponse::success(
            'Court blocks retrieved successfully.',
            CourtBlockResource::collection(
                $this->courtBlockService->getByCourt($court, $filters['from'] ?? null, $filters['to'] ?? null),
            ),
        );
    }

    public function store(StoreRequest $request, Court $court): JsonResponse
    {
        $block = $this->courtBlockService->create($court, $request->user(), $request->validated());

        return ApiResponse::success('Court block created successfully.', new CourtBlockResource($block), 201);
    }

    public function show(Court $court, CourtBlock $block): JsonResponse
    {
        $this->authorize('manageSchedules', $court);

        return ApiResponse::success('Court block retrieved successfully.', new CourtBlockResource($block));
    }

    public function update(StoreRequest $request, Court $court, CourtBlock $block): JsonResponse
    {
        $block = $this->courtBlockService->update($block, $request->validated());

        return ApiResponse::success('Court block updated successfully.', new CourtBlockResource($block));
    }

    public function destroy(Court $court, CourtBlock $block): JsonResponse
    {
        $this->authorize('manageSchedules', $court);

        $this->courtBlockService->delete($block);

        return ApiResponse::success('Court block deleted successfully.');
    }
}
