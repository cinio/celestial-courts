<?php

namespace App\Contracts\Repositories;

use Illuminate\Support\Collection;

interface CourtRepositoryInterface
{
    public function getCourtsByFacilityId(int $facilityId): Collection;
}
