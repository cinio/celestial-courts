<?php

namespace App\Repositories;

use App\Contracts\Repositories\CourtRepositoryInterface;
use App\Models\Court;
use Illuminate\Support\Collection;

class CourtRepository extends BaseRepository implements CourtRepositoryInterface
{
    public function __construct(Court $model)
    {
        parent::__construct($model);
    }

    public function getCourtsByFacilityId(int $facilityId): Collection
    {
        return $this->query()
            ->with('sport')
            ->where('facility_id', $facilityId)
            ->orderBy('court_number')
            ->orderBy('name')
            ->get();
    }
}
