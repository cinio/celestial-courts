<?php

namespace App\Repositories;

use App\Contracts\Repositories\BookingRepositoryInterface;
use App\Enums\BookingStatus;
use App\Enums\StaffPermission;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class BookingRepository extends BaseRepository implements BookingRepositoryInterface
{
    private const RELATIONS = ['facility', 'court.sport', 'user', 'checkin'];

    public function __construct(Booking $model)
    {
        parent::__construct($model);
    }

    public function paginateForCustomer(User $user, ?string $scope, int $perPage): LengthAwarePaginator
    {
        return $this->scoped($this->query()->where('user_id', $user->id), $scope, true)->paginate($perPage);
    }

    public function paginateForManager(User $user, array $filters, int $perPage): LengthAwarePaginator
    {
        $search = $filters['search'] ?? null;
        $seesBookings = [StaffPermission::ManageBookings->value, StaffPermission::CheckIn->value];

        $query = $this->query()
            ->when(!$user->isAdmin(), fn (Builder $q) => $q->whereHas('facility', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('owner_id', $user->id)
                ->orWhereHas('staff', fn (Builder $staff) => $staff
                    ->where('user_id', $user->id)
                    ->where('is_active', true)
                    ->whereHas('permissions', fn (Builder $p) => $p->whereIn('slug', $seesBookings))))))
            ->when($filters['facility_id'] ?? null, fn (Builder $q, $facilityId) => $q->where('facility_id', $facilityId))
            ->when($search, fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('booking_number', 'like', "%{$search}%")
                ->orWhere('guest_name', 'like', "%{$search}%")
                ->orWhere('guest_phone', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $u) => $u
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"))));

        // Lapsed holds are noise for the venue, so its Cancelled tab leaves them out.
        return $this->scoped($query, $filters['scope'] ?? null, false)->paginate($perPage);
    }

    /**
     * upcoming: not over yet (confirmed, checked in, or a live hold), soonest first;
     * past: played or no-show, newest first; cancelled: newest first.
     */
    private function scoped(Builder $query, ?string $scope, bool $withExpired): Builder
    {
        $now = LocalTime::nowAsWallClock();

        return $query
            ->with(self::RELATIONS)
            ->when($scope === 'upcoming', fn (Builder $q) => $q
                ->where('end_at', '>', $now)
                ->where(fn (Builder $q) => $q
                    ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::CheckedIn->value])
                    ->orWhere(fn (Builder $q) => $q
                        ->where('status', BookingStatus::Pending->value)
                        ->where('hold_expires_at', '>', now())))
                ->orderBy('start_at'))
            ->when($scope === 'past', fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q
                    ->whereIn('status', [BookingStatus::Completed->value, BookingStatus::NoShow->value])
                    ->orWhere(fn (Builder $q) => $q
                        ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::CheckedIn->value])
                        ->where('end_at', '<=', $now)))
                ->orderByDesc('start_at'))
            ->when($scope === 'cancelled', fn (Builder $q) => $q
                ->whereIn('status', $withExpired ? [BookingStatus::Cancelled->value, BookingStatus::Expired->value] : [BookingStatus::Cancelled->value])
                ->orderByDesc('updated_at'))
            ->when($scope === null, fn (Builder $q) => $q->orderByDesc('start_at'))
            ->orderByDesc('id');
    }

    public function paginateForFacility(Facility $facility, array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->query()
            ->with(self::RELATIONS)
            ->where('facility_id', $facility->id)
            ->when($filters['date'] ?? null, fn (Builder $q, string $date) => $q
                ->where('start_at', '>=', "{$date} 00:00:00")
                ->where('start_at', '<', \Carbon\CarbonImmutable::parse($date)->addDay()->format('Y-m-d 00:00:00')))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['court_id'] ?? null, fn (Builder $q, $courtId) => $q->where('court_id', $courtId))
            ->when($filters['customer_id'] ?? null, fn (Builder $q, $userId) => $q->where('user_id', $userId))
            ->when($filters['guest_name'] ?? null, fn (Builder $q, string $name) => $q->whereNull('user_id')->where('guest_name', $name))
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $q) => $q
                ->where('booking_number', 'like', "%{$search}%")
                ->orWhere('guest_name', 'like', "%{$search}%")
                ->orWhere('guest_phone', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $u) => $u
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"))))
            // Lapsed holds are noise for staff unless they ask for them.
            ->when(($filters['status'] ?? null) === null, fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('status', '!=', BookingStatus::Pending->value)
                ->orWhere('hold_expires_at', '>', now())))
            ->when(($filters['status'] ?? null) === null, fn (Builder $q) => $q->where('status', '!=', BookingStatus::Expired->value))
            // One day reads in time order; a customer's history or a search, newest first.
            ->when(isset($filters['date']), fn (Builder $q) => $q->orderBy('start_at'), fn (Builder $q) => $q->orderByDesc('start_at'))
            ->orderBy('court_id')
            ->paginate($perPage);
    }
}
