<?php

namespace App\Services;

use App\Contracts\Repositories\CourtPricingRuleRepositoryInterface;
use App\Models\Court;
use App\Models\CourtPricingRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A rule can target a day (day_of_week) and/or a time range (start/end).
 * Leaving one out means "every day" / "all day", so there are four kinds:
 *
 *   day + time   e.g. Saturday 18:00-22:00   (most specific)
 *   day only     e.g. Saturday
 *   time only    e.g. every day 18:00-22:00
 *   neither      the court's base price      (least specific)
 *
 * The booking price uses the most specific active rule that matches, so
 * rules of different kinds may overlap. Two active rules of the same kind
 * may not overlap (same day, overlapping times and effective dates), or the
 * price would be ambiguous.
 */
class CourtPricingRuleService
{
    public function __construct(
        protected CourtPricingRuleRepositoryInterface $courtPricingRuleRepository,
    ) {
    }

    public function getByCourt(Court $court): Collection
    {
        return $court->pricingRules()
            ->orderByRaw('day_of_week is null desc')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    public function create(Court $court, array $data): CourtPricingRule
    {
        return DB::transaction(function () use ($court, $data) {
            $this->assertNoOverlap($court, $data);

            return $this->courtPricingRuleRepository->create([
                ...$data,
                'court_id' => $court->id,
            ])->refresh(); // picks up column defaults: currency, is_active
        });
    }

    public function update(CourtPricingRule $rule, array $data): CourtPricingRule
    {
        DB::transaction(function () use ($rule, $data) {
            // Check the rule as it will be: fields not sent keep their values.
            $current = [
                'day_of_week' => $rule->day_of_week,
                'start_time' => $rule->start_time ? substr($rule->start_time, 0, 5) : null,
                'end_time' => $rule->end_time ? substr($rule->end_time, 0, 5) : null,
                'effective_from' => $rule->effective_from?->toDateString(),
                'effective_until' => $rule->effective_until?->toDateString(),
                'is_active' => $rule->is_active,
            ];
            $this->assertNoOverlap($rule->court, [...$current, ...$data], $rule->id);
            $this->courtPricingRuleRepository->update($rule, $data);
        });

        return $rule->refresh();
    }

    public function delete(CourtPricingRule $rule): void
    {
        $this->courtPricingRuleRepository->delete($rule);
    }

    private function assertNoOverlap(Court $court, array $data, ?int $ignoreId = null): void
    {
        if (array_key_exists('is_active', $data) && !$data['is_active']) {
            return;
        }

        $day = $data['day_of_week'] ?? null;
        $start = $data['start_time'] ?? null;
        $end = $data['end_time'] ?? null;
        $hasTimes = $start !== null;

        $sameKind = $court->pricingRules()
            ->where('is_active', true)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->when($day === null, fn ($query) => $query->whereNull('day_of_week'), fn ($query) => $query->where('day_of_week', $day))
            ->when($hasTimes, fn ($query) => $query->whereNotNull('start_time'), fn ($query) => $query->whereNull('start_time'))
            ->lockForUpdate()
            ->get();

        foreach ($sameKind as $other) {
            $timesOverlap = !$hasTimes || (
                $start < substr($other->end_time, 0, 5) && substr($other->start_time, 0, 5) < $end
            );

            $datesOverlap = $this->datesOverlap(
                $data['effective_from'] ?? null,
                $data['effective_until'] ?? null,
                $other->effective_from?->toDateString(),
                $other->effective_until?->toDateString(),
            );

            if ($timesOverlap && $datesOverlap) {
                throw ValidationException::withMessages([
                    'start_time' => ["This overlaps the \"{$other->name}\" rule. Change the day, times or dates, or deactivate one of them."],
                ]);
            }
        }
    }

    /** Date ranges with null = open-ended. */
    private function datesOverlap(?string $fromA, ?string $untilA, ?string $fromB, ?string $untilB): bool
    {
        return ($untilB === null || $fromA === null || $fromA <= $untilB)
            && ($untilA === null || $fromB === null || $fromB <= $untilA);
    }
}
