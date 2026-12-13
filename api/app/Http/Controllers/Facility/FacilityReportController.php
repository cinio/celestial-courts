<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Services\FacilityReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FacilityReportController extends Controller
{
    public function __construct(
        protected FacilityReportService $facilityReportService,
    ) {
    }

    /**
     * GET ?from=Y-m-d&to=Y-m-d (inclusive, at most a year; default: the last 30 days).
     */
    public function show(Request $request, Facility $facility): JsonResponse
    {
        $this->authorize('viewReports', $facility);

        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from', 'required_with:from'],
        ]);

        $to = CarbonImmutable::parse($filters['to'] ?? today()->toDateString());
        $from = CarbonImmutable::parse($filters['from'] ?? $to->subDays(29)->toDateString());

        abort_if($from->diffInDays($to) > 366, 422, 'Pick a range of a year or less.');

        return ApiResponse::success('Report retrieved successfully.', $this->facilityReportService->build($facility, $from, $to));
    }
}
