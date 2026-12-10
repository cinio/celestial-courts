<?php

namespace App\Repositories;

use App\Contracts\Repositories\CourtBlockRepositoryInterface;
use App\Models\CourtBlock;

class CourtBlockRepository extends BaseRepository implements CourtBlockRepositoryInterface
{
    public function __construct(CourtBlock $model)
    {
        parent::__construct($model);
    }
}
