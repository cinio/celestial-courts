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
     * A facility's bookings, filtered by date, status and court_id.
     */
    public function paginateForFacility(Facility $facility, array $filters, int $perPage): LengthAwarePaginator;
}
