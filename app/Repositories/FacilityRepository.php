<?php

namespace App\Repositories;

use App\Contracts\Repositories\FacilityRepositoryInterface;
use App\Models\Facility;

class FacilityRepository extends BaseRepository implements FacilityRepositoryInterface
{
    public function __construct(Facility $model)
    {
        return parent::__construct($model);
    }
}
