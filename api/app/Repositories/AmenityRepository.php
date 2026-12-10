<?php

namespace App\Repositories;

use App\Contracts\Repositories\AmenityRepositoryInterface;
use App\Models\Amenity;

class AmenityRepository extends BaseRepository implements AmenityRepositoryInterface
{
    public function __construct(Amenity $model)
    {
        parent::__construct($model);
    }
}
