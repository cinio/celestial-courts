<?php

namespace App\Repositories;

use App\Contracts\Repositories\FacilityStaffRepositoryInterface;
use App\Models\FacilityStaff;

class FacilityStaffRepository extends BaseRepository implements FacilityStaffRepositoryInterface
{
    public function __construct(FacilityStaff $model)
    {
        parent::__construct($model);
    }
}
