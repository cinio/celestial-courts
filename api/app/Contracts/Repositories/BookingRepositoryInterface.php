<?php

namespace App\Contracts\Repositories;

use App\Models\Facility;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BookingRepositoryInterface
{
    /**
     * A customer's bookings. Scope: upcoming, past, cancelled, or null for all.
     */
    public function paginateForCustomer(User $user, ?string $scope, int $perPage): LengthAwarePaginator;

    /**
     * Bookings at every facility the user owns, or works at with permission
     * to see bookings (all facilities for admins).
     * Filters: scope (upcoming, past, cancelled), facility_id, search.
     */
    public function paginateForManager(User $user, array $filters, int $perPage): LengthAwarePaginator;

    /**
     * A facility's bookings, filtered by date, status and court_id.
     */
    public function paginateForFacility(Facility $facility, array $filters, int $perPage): LengthAwarePaginator;
}
