<?php

namespace App\Repositories;

use App\Contracts\Repositories\BookingRepositoryInterface;
use App\Enums\BookingStatus;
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
        $now = LocalTime::nowAsWallClock();

        return $this->query()
            ->with(self::RELATIONS)
            ->where('user_id', $user->id)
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
                ->whereIn('status', [BookingStatus::Cancelled->value, BookingStatus::Expired->value])
                ->orderByDesc('updated_at'))
            ->when($scope === null, fn (Builder $q) => $q->orderByDesc('start_at'))
            ->orderByDesc('id')
            ->paginate($perPage);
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
            // Lapsed holds are noise for staff unless they ask for them.
            ->when(($filters['status'] ?? null) === null, fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('status', '!=', BookingStatus::Pending->value)
                ->orWhere('hold_expires_at', '>', now())))
            ->when(($filters['status'] ?? null) === null, fn (Builder $q) => $q->where('status', '!=', BookingStatus::Expired->value))
            ->orderBy('start_at')
            ->orderBy('court_id')
            ->paginate($perPage);
    }
}
