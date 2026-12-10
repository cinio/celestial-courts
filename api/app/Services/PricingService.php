<?php

namespace App\Services;

use App\Models\CourtPricingRule;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Picks the price of one slot from a court's pricing rules.
 *
 * A rule matches a slot when it is active, its effective dates include the
 * slot's date, its day (if any) is the slot's weekday, and its time range
 * (if any) contains the slot's start time. The most specific match wins:
 *
 *   day + time  >  day only  >  time only  >  base price (neither)
 *
 * Phase 2 refuses overlapping rules of the same kind, so there is at most
 * one match per level.
 */
class PricingService
{
    /**
     * @param  Collection<int, CourtPricingRule>  $rules  the court's rules
     * @param  string  $time  slot start, "H:i"
     */
    public function ruleFor(Collection $rules, CarbonInterface $date, string $time): ?CourtPricingRule
    {
        $day = $date->dayOfWeekIso;
        $dateString = $date->toDateString();

        return $rules
            ->filter(fn (CourtPricingRule $rule) => $rule->is_active
                && ($rule->effective_from === null || $rule->effective_from->toDateString() <= $dateString)
                && ($rule->effective_until === null || $rule->effective_until->toDateString() >= $dateString)
                && ($rule->day_of_week === null || $rule->day_of_week === $day)
                && ($rule->start_time === null || (substr($rule->start_time, 0, 5) <= $time && $time < substr($rule->end_time, 0, 5))))
            ->sortByDesc(fn (CourtPricingRule $rule) => self::specificity($rule))
            ->first();
    }

    public static function specificity(CourtPricingRule $rule): int
    {
        return match (true) {
            $rule->day_of_week !== null && $rule->start_time !== null => 3,
            $rule->day_of_week !== null => 2,
            $rule->start_time !== null => 1,
            default => 0,
        };
    }
}
