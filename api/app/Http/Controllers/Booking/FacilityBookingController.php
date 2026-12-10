<?php

namespace App\Http\Controllers\Booking;

use App\Contracts\Repositories\BookingRepositoryInterface;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookingController\FacilityIndexRequest;
use App\Http\Requests\BookingController\ManualStoreRequest;
use App\Http\Resources\BookingResource;
use App\Models\Facility;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;

class FacilityBookingController extends Controller
{
    public function __construct(
        protected BookingService $bookingService,
        protected BookingRepositoryInterface $bookingRepository,
    ) {
    }

    public function index(FacilityIndexRequest $request, Facility $facility): JsonResponse
    {
        $filters = $request->validated();

        return ApiResponse::paginated(
            'Bookings retrieved successfully.',
            $this->bookingRepository->paginateForFacility($facility, $filters, (int) ($filters['per_page'] ?? 50)),
            BookingResource::class,
        );
    }

    /**
     * A staff booking for a customer account or a walk-in guest. Confirmed at once.
     */
    public function store(ManualStoreRequest $request, Facility $facility): JsonResponse
    {
        $data = $request->validated();

        $customer = isset($data['customer_email'])
            ? ['user_id' => User::where('email', $data['customer_email'])->value('id')]
            : ['guest_name' => $data['guest_name'], 'guest_phone' => $data['guest_phone'] ?? null];

        $booking = $this->bookingService->bookManually(
            $request->user(),
            $this->bookingService->courtOfFacility($facility, (int) $data['court_id']),
            $data['start_at'],
            $data['end_at'],
            $customer,
            $data['notes'] ?? null,
        );

        return ApiResponse::success(
            'Booking created.',
            new BookingResource($booking->load(['facility', 'court.sport', 'user', 'checkin'])),
            201,
        );
    }
}
