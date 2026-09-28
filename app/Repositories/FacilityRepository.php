<?php

namespace App\Repositories;

use App\Contracts\Repositories\FacilityRepositoryInterface;
use App\Models\Facility;

class FacilityRepository implements FacilityRepositoryInterface
{
    protected Facility $model;

    public function __construct(Facility $model)
    {
        $this->model = $model;
    }

    public function getModel(): Facility
    {
        return $this->model;
    }
}
