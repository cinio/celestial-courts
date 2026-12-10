<?php

namespace App\Repositories;

use App\Contracts\Repositories\CourtScheduleRuleRepositoryInterface;
use App\Models\CourtScheduleRule;

class CourtScheduleRuleRepository extends BaseRepository implements CourtScheduleRuleRepositoryInterface
{
    public function __construct(CourtScheduleRule $model)
    {
        parent::__construct($model);
    }

    public function getByCourtId(int $courtId)
    {
        return $this->query()->where('court_id', $courtId)->orderBy('day_of_week')->get();
    }
}
