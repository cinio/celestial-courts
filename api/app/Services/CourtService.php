<?php

namespace App\Services;

use App\Contracts\Repositories\CourtRepositoryInterface;
use App\Models\Court;
use App\Models\Facility;
use Illuminate\Support\Collection;

class CourtService
{
    public function __construct(
        protected CourtRepositoryInterface $courtRepository,
    ) {
    }

    public function getByFacility(Facility $facility): Collection
    {
        return $this->courtRepository->getCourtsByFacilityId($facility->id);
    }

    public function create(Facility $facility, array $data): Court
    {
        $court = $this->courtRepository->create([
            ...$data,
            'facility_id' => $facility->id,
        ]);

        // refresh() picks up column defaults (is_active) the insert didn't set.
        return $court->refresh()->load('sport');
    }

    public function update(Court $court, array $data): Court
    {
        $this->courtRepository->update($court, $data);

        return $court->refresh()->load('sport');
    }

    public function delete(Court $court): void
    {
        $this->courtRepository->delete($court);
    }
}
