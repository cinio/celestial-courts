<?php

namespace App\Services;

use App\Contracts\Repositories\CourtScheduleRuleRepositoryInterface;

class CourtScheduleRuleService
{
    public function __construct(CourtScheduleRuleRepositoryInterface $courtScheduleRuleRepository)
    {
        $this->courtScheduleRuleRepository = $courtScheduleRuleRepository;
    }

    public function create(array $data)
    {
        $courtId = $data['court_id'];

        $schedules = [];

        foreach ($data['schedules'] as $row) {
            $schedules[] = $this->courtScheduleRuleRepository->updateOrCreate(
                [
                    'court_id' => $courtId,
                    'day_of_week' => $row['day_of_week'],
                ],
                [
                    'start_time' => $row['start_time'],
                    'end_time' => $row['end_time'],
                    'effective_from' => $row['effective_from'] ?? null,
                    'effective_until' => $row['effective_until'] ?? null,
                    'is_active' => $row['is_active'] ?? true,
                ],
            );
        }

        return $schedules;
    }

    public function getByCourtId(int $id)
    {
        return $this->courtScheduleRuleRepository->getByCourtId($id);
    }
}
