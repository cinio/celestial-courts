<?php

namespace App\Repositories;

use App\Contracts\Repositories\CourtScheduleRuleRepositoryInterface;
use App\Models\CourtScheduleRule;

class CourtScheduleRuleRepository extends BaseRepository implements CourtScheduleRuleRepositoryInterface
{
    public function __construct(CourtScheduleRule $model)
    {
        return parent::__construct($model);
    }

    public function getByCourtId(int $courtId)
    {
        return $this->model->where('court_id', $courtId)->get();
    }
}
