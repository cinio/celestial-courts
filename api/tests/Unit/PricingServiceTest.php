<?php

namespace Tests\Unit;

use App\Models\CourtPricingRule;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    private function rule(string $price, ?int $day = null, ?string $start = null, ?string $end = null, array $extra = []): CourtPricingRule
    {
        return (new CourtPricingRule())->forceFill([
            'price' => $price,
            'day_of_week' => $day,
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => true,
            ...$extra,
        ]);
    }

    private function price(array $rules, string $date, string $time): ?string
    {
        return (new PricingService())->ruleFor(collect($rules), CarbonImmutable::parse($date), $time)?->price;
    }

    public function test_the_most_specific_rule_wins(): void
    {
        $rules = [
            $this->rule('300.00'),
            $this->rule('450.00', start: '18:00:00', end: '22:00:00'),
            $this->rule('400.00', day: 6),
            $this->rule('500.00', day: 6, start: '18:00:00', end: '22:00:00'),
        ];

        $monday = '2030-06-10';
        $saturday = '2030-06-15';

        $this->assertSame('300.00', $this->price($rules, $monday, '10:00'));
        $this->assertSame('450.00', $this->price($rules, $monday, '18:00'));
        $this->assertSame('450.00', $this->price($rules, $monday, '21:00'));
        $this->assertSame('300.00', $this->price($rules, $monday, '22:00')); // end is exclusive
        $this->assertSame('400.00', $this->price($rules, $saturday, '10:00'));
        $this->assertSame('500.00', $this->price($rules, $saturday, '19:00'));
    }

    public function test_inactive_and_out_of_season_rules_are_ignored(): void
    {
        $rules = [
            $this->rule('300.00', extra: ['is_active' => false]),
            $this->rule('350.00', start: '08:00:00', end: '12:00:00', extra: ['effective_from' => '2030-07-01']),
            $this->rule('360.00', start: '12:00:00', end: '16:00:00', extra: ['effective_until' => '2030-06-01']),
        ];

        $this->assertNull($this->price($rules, '2030-06-10', '09:00'));
        $this->assertSame('350.00', $this->price($rules, '2030-07-01', '09:00'));
        $this->assertNull($this->price($rules, '2030-06-10', '13:00'));
    }
}
