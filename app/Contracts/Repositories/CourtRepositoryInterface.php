<?php

namespace App\Contracts\Repositories;

interface CourtRepositoryInterface
{
    public function getCourtsByFacilityId(string $facilityId);

    public function getCourtByOwnerId(string $ownerId);
}
