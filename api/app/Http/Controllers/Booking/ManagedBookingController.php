<?php

namespace App\Http\Controllers\Booking;

use App\Contracts\Repositories\BookingRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\ManagedBookingController\IndexRequest;
use App\Http\Resources\BookingResource;
use App\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * The Bookings tab of owners and staff: what customers booked at all the
 * facilities they own, or work at with manage-bookings or check-in.
 * (Their own bookings as a player are GET /bookings.)
 */
class ManagedBookingController extends Controller
{
    public function __construct(
        protected BookingRepositoryInterface $bookingRepository,
    ) {
    }

    public function index(IndexRequest $request): JsonResponse
    {
        $filters = $request->validated();

        return ApiResponse::paginated(
            'Bookings retrieved successfully.',
            $this->bookingRepository->paginateForManager($request->user(), $filters, (int) ($filters['per_page'] ?? 20)),
            BookingResource::class,
        );
    }
}
