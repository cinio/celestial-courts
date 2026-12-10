<?php

namespace App\Repositories;

use App\Contracts\Repositories\SportRepositoryInterface;
use App\Models\Sport;

class SportRepository extends BaseRepository implements SportRepositoryInterface
{
    public function __construct(Sport $model)
    {
        parent::__construct($model);
    }
}
