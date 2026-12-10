<?php

namespace App\Services;

use App\Contracts\Repositories\CourtScheduleRuleRepositoryInterface;
use App\Models\Court;
use App\Models\CourtScheduleRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CourtScheduleRuleService
{
    public function __construct(
        protected CourtScheduleRuleRepositoryInterface $courtScheduleRuleRepository,
    ) {
    }

    public function getByCourt(Court $court): Collection
    {
        return $this->courtScheduleRuleRepository->getByCourtId($court->id);
    }

    /**
     * Create or replace the rule for each given day of the week.
     *
     * @param  array<int, array<string, mixed>>  $schedules
     */
    public function upsert(Court $court, array $schedules): Collection
    {
        DB::transaction(function () use ($court, $schedules) {
            foreach ($schedules as $row) {
                $this->courtScheduleRuleRepository->updateOrCreate(
                    [
                        'court_id' => $court->id,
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
        });

        return $this->getByCourt($court);
    }

    public function update(CourtScheduleRule $rule, array $data): CourtScheduleRule
    {
        $this->courtScheduleRuleRepository->update($rule, $data);

        return $rule->refresh();
    }

    public function delete(CourtScheduleRule $rule): void
    {
        $this->courtScheduleRuleRepository->delete($rule);
    }
}
