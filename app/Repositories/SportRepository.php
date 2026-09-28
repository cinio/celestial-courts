<?php

namespace App\Repositories;

use App\Contracts\Repositories\SportRepositoryInterface;
use App\Models\Sport;

class SportRepository implements SportRepositoryInterface
{
    protected Sport $model;

    public function __construct(Sport $model)
    {
        $this->model = $model;
    }

    public function getModel(): Sport
    {
        return $this->model;
    }
}
