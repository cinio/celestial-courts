<?php

namespace App\Http\Controllers\Booking;

use App\Contracts\Repositories\BookingRepositoryInterface;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookingController\CancelRequest;
use App\Http\Requests\BookingController\IndexRequest;
use App\Http\Requests\BookingController\StoreRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Customer bookings, plus the staff actions on one booking
 * (cancel, check-in, no-show). Facility lists and manual bookings live in
 * FacilityBookingController.
 */
class BookingController extends Controller
{
    private const RELATIONS = ['facility', 'court.sport', 'user', 'checkin'];

    public function __construct(
        protected BookingService $bookingService,
        protected BookingRepositoryInterface $bookingRepository,
    ) {
    }

    public function index(IndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated(
            'Bookings retrieved successfully.',
            $this->bookingRepository->paginateForCustomer(
                $request->user(),
                $request->validated('scope'),
                (int) ($request->validated('per_page') ?? 20),
            ),
            BookingResource::class,
        );
    }

    /**
     * Hold the slots; the customer pays (POST /bookings/{id}/pay) within
     * hold_minutes to confirm them.
     */
    public function store(StoreRequest $request): JsonResponse
    {
        $data = $request->validated();
        $court = Court::with('facility')->findOrFail($data['court_id']);
        $this->authorize('view', $court->facility);

        $booking = $this->bookingService->hold(
            $request->user(),
            $court,
            $data['start_at'],
            $data['end_at'],
            $data['notes'] ?? null,
        );

        return ApiResponse::success(
            'Slots held. Pay online before hold_expires_at to confirm the booking.',
            new BookingResource($booking->load(self::RELATIONS)),
            201,
        );
    }

    public function show(Booking $booking): JsonResponse
    {
        $this->authorize('view', $booking);

        return ApiResponse::success('Booking retrieved successfully.', new BookingResource($booking->load(self::RELATIONS)));
    }

    public function confirm(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('confirm', $booking);

        $booking = $this->bookingService->confirm($booking, $request->user());

        return ApiResponse::success('Booking confirmed. Pay at the venue.', new BookingResource($booking->load(self::RELATIONS)));
    }

    /**
     * The customer, or facility staff with manage-bookings (full refund).
     */
    public function cancel(CancelRequest $request, Booking $booking): JsonResponse
    {
        $user = $request->user();
        $byFacility = (int) $booking->user_id !== (int) $user->id;

        $booking = $this->bookingService->cancel($booking, $user, $byFacility, $request->validated('reason'));

        return ApiResponse::success('Booking cancelled.', new BookingResource($booking->load(self::RELATIONS)));
    }

    public function checkIn(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('checkIn', $booking);

        $booking = $this->bookingService->checkIn($booking, $request->user());

        return ApiResponse::success('Checked in.', new BookingResource($booking->load(self::RELATIONS)));
    }

    public function noShow(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('markNoShow', $booking);

        $booking = $this->bookingService->markNoShow($booking, $request->user());

        return ApiResponse::success('Marked as a no-show.', new BookingResource($booking->load(self::RELATIONS)));
    }
}
