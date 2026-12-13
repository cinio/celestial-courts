<?php

namespace App\Http\Controllers\Facility;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Support\LocalTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Everyone who has booked at the facility (accounts and walk-in guests),
 * with how often they come, no-shows and cancellations. Their bookings are
 * then listed with GET /facilities/{facility}/bookings?customer_id= or
 * ?guest_name=.
 */
class FacilityCustomerController extends Controller
{
    /**
     * GET ?search= (name, email, phone or booking number) &page=
     */
    public function index(Request $request, Facility $facility): JsonResponse
    {
        $this->authorize('viewBookings', $facility);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $now = LocalTime::nowAsWallClock()->format('Y-m-d H:i:s');
        $search = $filters['search'] ?? null;
        $played = "'" . implode("','", [...BookingStatus::earning(), BookingStatus::NoShow->value]) . "'";
        $earning = "'" . implode("','", BookingStatus::earning()) . "'";
        $upcoming = "'" . implode("','", [BookingStatus::Confirmed->value, BookingStatus::Pending->value]) . "'";

        $customers = Booking::query()
            ->leftJoin('users', 'users.id', '=', 'bookings.user_id')
            ->where('bookings.facility_id', $facility->id)
            ->where('bookings.status', '!=', BookingStatus::Expired->value)
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('users.name', 'like', "%{$search}%")
                ->orWhere('users.email', 'like', "%{$search}%")
                ->orWhere('users.phone', 'like', "%{$search}%")
                ->orWhere('bookings.guest_name', 'like', "%{$search}%")
                ->orWhere('bookings.guest_phone', 'like', "%{$search}%")
                ->orWhere('bookings.booking_number', 'like', "%{$search}%")))
            ->groupBy('bookings.user_id', 'users.name', 'users.email', 'users.phone', DB::raw('CASE WHEN bookings.user_id IS NULL THEN bookings.guest_name END'))
            ->selectRaw('bookings.user_id')
            ->selectRaw('COALESCE(users.name, MAX(bookings.guest_name)) as name')
            ->selectRaw('users.email as email')
            ->selectRaw('COALESCE(users.phone, MAX(bookings.guest_phone)) as phone')
            ->selectRaw("SUM(CASE WHEN bookings.status IN ({$played}) THEN 1 ELSE 0 END) as bookings")
            ->selectRaw("SUM(CASE WHEN bookings.status IN ({$upcoming}) AND bookings.start_at > ? THEN 1 ELSE 0 END) as upcoming", [$now])
            ->selectRaw("SUM(CASE WHEN bookings.status = 'no_show' THEN 1 ELSE 0 END) as no_shows")
            ->selectRaw("SUM(CASE WHEN bookings.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->selectRaw("SUM(CASE WHEN bookings.status IN ({$earning}) THEN bookings.total_amount ELSE 0 END) as total_spent")
            ->selectRaw('MAX(bookings.start_at) as last_booking_at')
            ->orderByDesc('last_booking_at')
            ->paginate((int) ($filters['per_page'] ?? 30));

        $customers->getCollection()->transform(fn ($row) => [
            'user_id' => $row->user_id,
            'name' => $row->name ?? 'Guest',
            'email' => $row->email,
            'phone' => $row->phone,
            'walk_in' => $row->user_id === null,
            'bookings' => (int) $row->bookings,
            'upcoming' => (int) $row->upcoming,
            'no_shows' => (int) $row->no_shows,
            'cancelled' => (int) $row->cancelled,
            'total_spent' => round((float) $row->total_spent, 2),
            'last_booking_at' => $row->last_booking_at ? substr((string) $row->last_booking_at, 0, 16) : null,
        ]);

        // Same shape as ApiResponse::paginated (the rows are plain arrays, not resources).
        return response()->json([
            'message' => 'Customers retrieved successfully.',
            'data' => $customers->items(),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
                'last_page' => $customers->lastPage(),
            ],
        ]);
    }
}
