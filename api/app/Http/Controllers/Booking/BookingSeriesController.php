<?php

namespace App\Http\Controllers\Booking;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookingSeriesController\PreviewRequest;
use App\Http\Requests\BookingSeriesController\StoreRequest;
use App\Http\Resources\BookingSeriesResource;
use App\Models\BookingSeries;
use App\Models\Court;
use App\Services\BookingSeriesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Weekly bookings for customers (see BookingSeriesService).
 */
class BookingSeriesController extends Controller
{
    private const RELATIONS = ['facility', 'court', 'bookings.facility', 'bookings.court.sport', 'bookings.user', 'bookings.checkin'];

    public function __construct(
        protected BookingSeriesService $bookingSeriesService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $series = BookingSeries::query()
            ->with(['facility', 'court', 'bookings'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return ApiResponse::success('Weekly bookings retrieved successfully.', BookingSeriesResource::collection($series));
    }

    /**
     * POST /booking-series/preview: which weeks are free, and their prices.
     */
    public function preview(PreviewRequest $request): JsonResponse
    {
        $data = $request->validated();
        $court = Court::with('facility')->findOrFail($data['court_id']);
        $this->authorize('view', $court->facility);

        return ApiResponse::success(
            'Weekly booking preview.',
            $this->bookingSeriesService->preview($court, $data['start_at'], $data['end_at'], (int) $data['weeks']),
        );
    }

    public function store(StoreRequest $request): JsonResponse
    {
        $data = $request->validated();
        $court = Court::with('facility')->findOrFail($data['court_id']);
        $this->authorize('view', $court->facility);
        $result = $this->bookingSeriesService->create($request->user(), $court, $data);

        return ApiResponse::success(
            'Weekly booking held. Pay for every week online (POST /booking-series/{id}/pay) before pay_by to confirm it.',
            [
                'series' => new BookingSeriesResource($result['series']->load(self::RELATIONS)),
                'skipped' => $result['skipped'],
            ],
            201,
        );
    }

    public function show(Request $request, BookingSeries $series): JsonResponse
    {
        $this->authorizeView($request, $series);

        return ApiResponse::success('Weekly booking retrieved successfully.', new BookingSeriesResource($series->load(self::RELATIONS)));
    }

    /**
     * Cancel every week that hasn't started. The customer gets each week's
     * own refund; staff with manage-bookings cancel in full.
     */
    public function cancel(Request $request, BookingSeries $series): JsonResponse
    {
        $user = $request->user();
        $isCustomer = (int) $series->user_id === (int) $user->id;
        abort_unless($isCustomer || $user->can('manageBookings', $series->facility), 403);

        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:500']])['reason'] ?? null;
        $series = $this->bookingSeriesService->cancel($series, $user, !$isCustomer, $reason);

        return ApiResponse::success('Weekly booking cancelled.', new BookingSeriesResource($series->load(self::RELATIONS)));
    }

    private function authorizeView(Request $request, BookingSeries $series): void
    {
        $user = $request->user();

        abort_unless((int) $series->user_id === (int) $user->id || $user->can('viewBookings', $series->facility), 403);
    }
}
