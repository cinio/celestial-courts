<?php

namespace App\Repositories;

use App\Contracts\Repositories\FacilityOperatingHourRepositoryInterface;
use App\Models\FacilityOperatingHour;

class FacilityOperatingHourRepository extends BaseRepository implements FacilityOperatingHourRepositoryInterface
{
    public function __construct(FacilityOperatingHour $model)
    {
        return parent::__construct($model);
    }

    public function getOperatingHoursByFacilityId(int $facilityId)
    {
        return $this->model->where('facility_id', $facilityId)->get();
    }
}
