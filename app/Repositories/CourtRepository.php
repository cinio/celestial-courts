<?php

namespace App\Repositories;

use App\Contracts\Repositories\CourtRepositoryInterface;
use App\Models\Court;

class CourtRepository extends BaseRepository implements CourtRepositoryInterface
{
    public function __construct(Court $model)
    {
        return parent::__construct($model);
    }

    public function getCourtsByFacilityId(string $facilityId)
    {
        return $this->model->where('facility_id', $facilityId)->get();
    }

    public function getCourtByOwnerId(string $ownerId)
    {
        return $this->model
            ->leftJoin('facilities', 'courts.facility_id', '=', 'facilities.id')
            ->where('owner_id', $ownerId)->get();
    }
}
