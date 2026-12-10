<?php

namespace Database\Factories;

use App\Models\Court;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Defaults to a base price (every day, all day).
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CourtPricingRule>
 */
class CourtPricingRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'court_id' => Court::factory(),
            'name' => 'Base price',
            'day_of_week' => null,
            'start_time' => null,
            'end_time' => null,
            'price' => '300.00',
            'currency' => 'PHP',
            'effective_from' => null,
            'effective_until' => null,
            'is_active' => true,
        ];
    }
}
