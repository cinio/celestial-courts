<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Customers act on their own bookings; facility managers act on their
 * facility's bookings (see FacilityPolicy). Admins pass via Gate::before.
 */
class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $this->isCustomer($user, $booking)
            || $user->can('viewBookings', $booking->facility);
    }

    /**
     * Staff with manage-bookings, when the customer paid at the desk.
     * Customers confirm by paying online (pay).
     */
    public function confirm(User $user, Booking $booking): bool
    {
        return $user->can('manageBookings', $booking->facility);
    }

    /** Only the customer pays for their booking. */
    public function pay(User $user, Booking $booking): bool
    {
        return $this->isCustomer($user, $booking);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->isCustomer($user, $booking)
            || $user->can('manageBookings', $booking->facility);
    }

    public function checkIn(User $user, Booking $booking): bool
    {
        return $user->can('checkIn', $booking->facility);
    }

    public function markNoShow(User $user, Booking $booking): bool
    {
        return $user->can('checkIn', $booking->facility);
    }

    private function isCustomer(User $user, Booking $booking): bool
    {
        return $booking->user_id !== null && (int) $booking->user_id === (int) $user->id;
    }
}
