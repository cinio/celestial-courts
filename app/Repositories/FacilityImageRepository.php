<?php

namespace App\Repositories;

use App\Contracts\Repositories\FacilityImageRepositoryInterface;
use App\Models\FacilityImage;

class FacilityImageRepository implements FacilityImageRepositoryInterface
{
    protected FacilityImage $model;

    public function __construct(FacilityImage $model)
    {
        $this->model = $model;
    }

    public function getModel(): FacilityImage
    {
        return $this->model;
    }
}
