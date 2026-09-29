<?php

namespace App\Contracts\Repositories;

interface FacilityOperatingHourRepositoryInterface
{
    public function getOperatingHoursByFacilityId(int $facilityId);
}
