<?php

namespace App\Repositories;

use App\Contracts\Repositories\FacilityOperatingHourRepositoryInterface;
use App\Models\FacilityOperatingHour;

class FacilityOperatingHourRepository extends BaseRepository implements FacilityOperatingHourRepositoryInterface
{
    public function __construct(FacilityOperatingHour $model)
    {
        parent::__construct($model);
    }

    public function getOperatingHoursByFacilityId(int $facilityId)
    {
        return $this->query()->where('facility_id', $facilityId)->orderBy('day_of_week')->get();
    }
}
