<?php

namespace App\Repositories;

use App\Contracts\Repositories\FacilityImageRepositoryInterface;
use App\Models\FacilityImage;

class FacilityImageRepository extends BaseRepository implements FacilityImageRepositoryInterface
{
    public function __construct(FacilityImage $model)
    {
        return parent::__construct($model);
    }
}
