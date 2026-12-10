<?php

namespace App\Services;

use App\Contracts\Repositories\FacilityRepositoryInterface;
use App\Models\Facility;
use App\Models\User;
use App\Support\Slug;
use Illuminate\Support\Collection;

class FacilityService
{
    public function __construct(
        protected FacilityRepositoryInterface $facilityRepository,
    ) {
    }

    /**
     * All facilities, or only those $member owns or is active staff at.
     */
    public function getAll(?User $member = null): Collection
    {
        return $this->facilityRepository->query()
            ->when($member, fn ($query) => $query->where(
                fn ($query) => $query
                    ->where('owner_id', $member->id)
                    ->orWhereHas('staff', fn ($staff) => $staff->where('user_id', $member->id)->where('is_active', true)),
            ))
            ->orderBy('name')
            ->get();
    }

    /**
     * Load what the facility detail response shows.
     */
    public function loadDetails(Facility $facility): Facility
    {
        return $facility->load(['images', 'courts.sport', 'operatingHours', 'amenities']);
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
