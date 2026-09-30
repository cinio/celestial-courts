<?php

namespace App\Contracts\Repositories;

interface CourtScheduleRuleRepositoryInterface
{
    public function getByCourtId(int $id);
}
