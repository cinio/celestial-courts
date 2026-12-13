<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\FacilityBlockController\StoreRequest;
use App\Http\Resources\FacilityBlockResource;
use App\Models\CourtBlock;
use App\Models\Facility;
use App\Services\FacilityBlockService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Court blocks across a whole facility: the day view lists them, and
 * owners/staff with manage-schedules create them (once or weekly) and
 * remove them (one, the rest of the series, or the whole series).
 */
class FacilityBlockController extends Controller
{
    public function __construct(
        protected FacilityBlockService $facilityBlockService,
    ) {
    }

    /**
     * GET ?date=Y-m-d (one day), or ?from=Y-m-d&to=Y-m-d (inclusive days).
     */
    public function index(Request $request, Facility $facility): JsonResponse
    {
        abort_unless(
            $request->user()->can('viewBookings', $facility) || $request->user()->can('manageSchedules', $facility),
            403,
        );

        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'from' => ['nullable', 'date_format:Y-m-d', 'required_without:date'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from', 'required_with:from'],
        ]);

        $from = CarbonImmutable::parse($filters['date'] ?? $filters['from']);
        $to = CarbonImmutable::parse($filters['date'] ?? $filters['to'])->addDay();

        return ApiResponse::success(
            'Court blocks retrieved successfully.',
            FacilityBlockResource::collection($this->facilityBlockService->between($facility, $from->format('Y-m-d 00:00'), $to->format('Y-m-d 00:00'))),
        );
    }

    public function store(StoreRequest $request, Facility $facility): JsonResponse
    {
        $result = $this->facilityBlockService->create($facility, $request->user(), $request->validated());
        $count = $result['blocks']->count();

        return ApiResponse::success(
            $count === 1 ? 'Court blocked.' : "{$count} blocks created.",
            [
                'blocks' => FacilityBlockResource::collection($result['blocks']->each->load('court')),
                'skipped' => $result['skipped'],
            ],
            201,
        );
    }

    /**
     * DELETE ?scope=one (default) | following | series
     */
    public function destroy(Request $request, Facility $facility, CourtBlock $block): JsonResponse
    {
        $this->authorize('manageSchedules', $facility);
        abort_unless((int) $block->court?->facility_id === (int) $facility->id, 404);

        $scope = $request->validate(['scope' => ['nullable', Rule::in(['one', 'following', 'series'])]])['scope'] ?? 'one';
        $count = $this->facilityBlockService->delete($facility, $request->user(), $block, $scope);

        return ApiResponse::success($count === 1 ? 'Block removed.' : "{$count} blocks removed.", ['removed' => $count]);
    }
}
