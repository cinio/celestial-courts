<?php

namespace Tests\Unit;

use App\Models\CancellationPolicy;
use App\Models\CancellationPolicyRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CancellationPolicyRefundTest extends TestCase
{
    private function policy(array $rules): CancellationPolicy
    {
        $policy = new CancellationPolicy();
        $policy->setRelation('rules', collect($rules)->map(
            fn ($percentage, $hours) => new CancellationPolicyRule(['hours_before_booking' => $hours, 'refund_percentage' => $percentage]),
        )->values());

        return $policy;
    }

    public static function cases(): array
    {
        return [
            '2 days before' => [48, 100.0],
            'exactly 24h before' => [24, 100.0],
            '23.5h before' => [23.5, 50.0],
            'exactly 6h before' => [6, 50.0],
            '5h before' => [5, 0.0],
            'after it started' => [-1, 0.0],
        ];
    }

    #[DataProvider('cases')]
    public function test_refund_uses_the_largest_threshold_still_met(float $hoursBefore, float $expected): void
    {
        $policy = $this->policy([6 => 50, 24 => 100]);

        $this->assertSame($expected, $policy->refundPercentageFor($hoursBefore));
    }

    public function test_a_zero_hour_rule_refunds_right_up_to_the_start(): void
    {
        $policy = $this->policy([0 => 25]);

        $this->assertSame(25.0, $policy->refundPercentageFor(0.1));
        $this->assertSame(0.0, $policy->refundPercentageFor(-0.1));
    }
}
