<?php

namespace App\Services;

use App\Contracts\Repositories\FacilityRepositoryInterface;
use App\Enums\StaffPermission;
use App\Models\Facility;
use App\Models\User;
use App\Support\Slug;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FacilityService
{
    private const KM_PER_DEGREE = 111.32;

    public function __construct(
        protected FacilityRepositoryInterface $facilityRepository,
        protected AvailabilityService $availabilityService,
    ) {
    }

    /**
     * The cities that have facilities the user can find, with how many, for
     * picking an area. Customers see active facilities; owners and staff
     * their own.
     *
     * @return Collection<int, array{city: string, province: ?string, facilities_count: int}>
     */
    public function cities(?User $member = null): Collection
    {
        return $this->facilityRepository->query()
            ->when($member, fn (Builder $q) => $q->runBy($member), fn (Builder $q) => $q->where('is_active', true))
            ->selectRaw('city, MIN(province) as province, COUNT(*) as facilities_count')
            ->groupBy('city')
            ->orderByDesc('facilities_count')
            ->orderBy('city')
            ->get()
            ->map(fn (Facility $row) => [
                'city' => $row->city,
                'province' => $row->province,
                'facilities_count' => (int) $row->facilities_count,
            ])
            ->values();
    }

    /**
     * Customer search over active facilities.
     *
     * Filters: q (name, address, city or province), city, sport_id, lat + lng (+ radius_km), date (has
     * at least one free slot that day, for sport_id if given). Distance uses
     * an equirectangular approximation, which is accurate well within 1%
     * at city scale and needs only arithmetic, so it runs on MySQL and SQLite.
     *
     * With `date` + `start_time` + `end_time`, only facilities with a court
     * free for that whole range, each with `available_courts`.
     *
     * With `date`, availability is checked in PHP for every candidate
     * before paginating. Fine for launch volumes; cache it if it gets slow.
     *
     * With $member, only the facilities they own or work at, hidden ones included.
     */
    public function search(array $filters, int $perPage, int $page, ?User $member = null): LengthAwarePaginator
    {
        $query = $this->facilityRepository->query()
            ->with('coverImage')
            ->when($member, fn (Builder $q) => $q->runBy($member), fn (Builder $q) => $q->where('is_active', true))
            // Name, or where it is: street or area (in the address), city or province.
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(fn (Builder $match) => $match
                ->where('name', 'like', '%' . $term . '%')
                ->orWhere('address', 'like', '%' . $term . '%')
                ->orWhere('city', 'like', '%' . $term . '%')
                ->orWhere('province', 'like', '%' . $term . '%')))
            ->when($filters['city'] ?? null, fn (Builder $q, $city) => $q->where('city', $city))
            ->when($filters['sport_id'] ?? null, fn (Builder $q, $sportId) => $q->whereHas(
                'courts',
                fn (Builder $courts) => $courts->where('sport_id', $sportId)->where('is_active', true),
            ));

        $hasPoint = isset($filters['lat'], $filters['lng']);

        if ($hasPoint) {
            $lat = (float) $filters['lat'];
            $lng = (float) $filters['lng'];
            $cos = cos(deg2rad($lat));
            $radiusKm = (float) ($filters['radius_km'] ?? 10);
            $distanceSquared = '((latitude - ?) * (latitude - ?) + ((longitude - ?) * ?) * ((longitude - ?) * ?))';
            $bindings = [$lat, $lat, $lng, $cos, $lng, $cos];

            $query->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->select('facilities.*')
                ->selectRaw("{$distanceSquared} as distance_sq", $bindings)
                // A literal, not a binding: SQLite compares a bound (text) value as
                // greater than any number, which would disable the radius.
                ->whereRaw($distanceSquared . ' <= ' . sprintf('%.12F', ($radiusKm / self::KM_PER_DEGREE) ** 2), $bindings)
                ->orderBy('distance_sq');
        } else {
            $query->orderBy('name');
        }

        if (!empty($filters['date'])) {
            $date = CarbonImmutable::parse($filters['date']);
            $sportId = isset($filters['sport_id']) ? (int) $filters['sport_id'] : null;
            $timeRange = isset($filters['start_time'], $filters['end_time']);

            $matching = $query->get()
                ->filter(function (Facility $facility) use ($date, $sportId, $timeRange, $filters) {
                    if (!$timeRange) {
                        return $this->availabilityService->facilityHasAvailability($facility, $date, $sportId);
                    }

                    // Only facilities with a court free for the whole range,
                    // listing those courts.
                    $courts = $this->availabilityService->courtsFreeFor($facility, $date, $filters['start_time'], $filters['end_time'], $sportId);
                    $facility->setAttribute('available_courts', $courts->map(fn (array $entry) => [
                        'id' => $entry['court']->id,
                        'name' => $entry['court']->name,
                        'court_number' => $entry['court']->court_number,
                        'image_url' => $entry['court']->imageUrl(),
                        'sport' => $entry['court']->sport ? ['id' => $entry['court']->sport->id, 'name' => $entry['court']->sport->name] : null,
                        'start_at' => $entry['slots'][0]['start_at'],
                        'end_at' => end($entry['slots'])['end_at'],
                        'total_price' => $entry['total'],
                        'currency' => 'PHP',
                    ])->all());

                    return $courts->isNotEmpty();
                })
                ->values();

            $paginator = new LengthAwarePaginator(
                $matching->forPage($page, $perPage)->values(),
                $matching->count(),
                $perPage,
                $page,
            );
        } else {
            $paginator = $query->paginate($perPage, ['*'], 'page', $page);
        }

        $facilities = $paginator->getCollection();

        if ($hasPoint) {
            $facilities->each(fn (Facility $facility) => $facility->setAttribute(
                'distance_km',
                round(sqrt((float) $facility->distance_sq) * self::KM_PER_DEGREE, 2),
            ));
        }

        $this->attachPriceRanges($facilities);

        return $paginator;
    }

    /**
     * All facilities, or only those $member owns or is active staff at.
     */
    public function getAll(?User $member = null): Collection
    {
        $facilities = $this->facilityRepository->query()
            ->with('coverImage')
            ->when($member, fn ($query) => $query
                ->where(fn ($query) => $query
                    ->where('owner_id', $member->id)
                    ->orWhereHas('staff', fn ($staff) => $staff->where('user_id', $member->id)->where('is_active', true)))
                ->with(['staff' => fn ($staff) => $staff->where('user_id', $member->id)->where('is_active', true)->with('permissions')]))
            ->orderBy('name')
            ->get();

        // What the member may do at each facility, so apps can hide the rest.
        if ($member) {
            $facilities->each(function (Facility $facility) use ($member) {
                $isOwner = (int) $facility->owner_id === (int) $member->id;

                $facility->setAttribute('membership', [
                    'role' => $isOwner ? 'owner' : 'staff',
                    'permissions' => $isOwner
                        ? array_column(StaffPermission::cases(), 'value')
                        : $facility->staff->flatMap->permissions->pluck('slug')->unique()->values()->all(),
                ]);
                $facility->unsetRelation('staff');
            });
        }

        return $facilities;
    }

    /**
     * Load what the facility detail response shows.
     */
    public function loadDetails(Facility $facility): Facility
    {
        $facility->load([
            'images',
            'courts' => fn ($q) => $q->with('sport')->orderBy('court_number')->orderBy('name'),
            'operatingHours' => fn ($q) => $q->orderBy('day_of_week'),
            'amenities' => fn ($q) => $q->orderBy('name'),
            'defaultCancellationPolicy.rules',
        ]);

        $facility->setAttribute(
            'sports',
            $facility->courts->where('is_active', true)->pluck('sport')->unique('id')->sortBy('name')->values(),
        );

        $this->attachPriceRanges(collect([$facility]));

        return $facility;
    }

    /**
     * price_range = lowest and highest active hourly price over the
     * facility's active courts, or null when nothing is priced.
     */
    private function attachPriceRanges(Collection $facilities): void
    {
        if ($facilities->isEmpty()) {
            return;
        }

        $ranges = DB::table('court_pricing_rules')
            ->join('courts', 'courts.id', '=', 'court_pricing_rules.court_id')
            ->whereIn('courts.facility_id', $facilities->pluck('id'))
            ->where('courts.is_active', true)
            ->whereNull('courts.deleted_at')
            ->where('court_pricing_rules.is_active', true)
            ->whereNull('court_pricing_rules.deleted_at')
            ->groupBy('courts.facility_id')
            ->selectRaw('courts.facility_id, min(court_pricing_rules.price) as min_price, max(court_pricing_rules.price) as max_price')
            ->get()
            ->keyBy('facility_id');

        $facilities->each(function (Facility $facility) use ($ranges) {
            $range = $ranges->get($facility->id);

            $facility->setAttribute('price_range', $range ? [
                'min' => number_format((float) $range->min_price, 2, '.', ''),
                'max' => number_format((float) $range->max_price, 2, '.', ''),
                'currency' => 'PHP',
            ] : null);
        });
    }

    public function create(User $owner, array $data): Facility
    {
        return $this->facilityRepository->create([
            ...$data,
            'owner_id' => $owner->id,
            'slug' => $this->uniqueSlug($data['name']),
        ])->refresh(); // picks up column defaults such as is_active
    }

    public function update(Facility $facility, array $data): Facility
    {
        if (isset($data['name']) && $data['name'] !== $facility->name) {
            $data['slug'] = $this->uniqueSlug($data['name'], $facility->id);
        }

        $this->facilityRepository->update($facility, $data);

        return $facility->refresh();
    }

    public function delete(Facility $facility): void
    {
        $this->facilityRepository->delete($facility);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        return Slug::unique(Facility::withTrashed(), $name, $ignoreId);
    }
}
