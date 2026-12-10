<?php

namespace App\Services;

use App\Contracts\Repositories\AmenityRepositoryInterface;
use App\Models\Amenity;
use App\Models\Facility;
use App\Support\Slug;
use Illuminate\Support\Collection;

class AmenityService
{
    public function __construct(
        protected AmenityRepositoryInterface $amenityRepository,
    ) {
    }

    public function getAll(): Collection
    {
        return $this->amenityRepository->query()->orderBy('name')->get();
    }

    public function create(array $data): Amenity
    {
        return $this->amenityRepository->create([
            ...$data,
            'slug' => Slug::unique(Amenity::withTrashed(), $data['name']),
        ])->refresh(); // picks up column defaults such as is_active
    }

    public function update(Amenity $amenity, array $data): Amenity
    {
        if (isset($data['name']) && $data['name'] !== $amenity->name) {
            $data['slug'] = Slug::unique(Amenity::withTrashed(), $data['name'], $amenity->id);
        }

        $this->amenityRepository->update($amenity, $data);

        return $amenity->refresh();
    }

    public function delete(Amenity $amenity): void
    {
        $amenity->facilities()->detach();
        $this->amenityRepository->delete($amenity);
    }

    /**
     * Make the facility's amenities exactly $amenityIds.
     */
    public function syncForFacility(Facility $facility, array $amenityIds): Collection
    {
        $facility->amenities()->sync($amenityIds);

        return $facility->amenities()->orderBy('name')->get();
    }
}
