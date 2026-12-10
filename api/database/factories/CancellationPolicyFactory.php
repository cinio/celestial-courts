<?php

namespace Database\Factories;

use App\Models\CancellationPolicy;
use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CancellationPolicy>
 */
class CancellationPolicyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'facility_id' => Facility::factory(),
            'name' => fake()->unique()->words(2, true) . ' policy',
            'description' => null,
            'is_default' => false,
            'is_active' => true,
        ];
    }

    /**
     * @param  array<int, float>  $rules  hours_before_booking => refund_percentage
     */
    public function withRules(array $rules): static
    {
        return $this->afterCreating(function (CancellationPolicy $policy) use ($rules) {
            foreach ($rules as $hours => $percentage) {
                $policy->rules()->create(['hours_before_booking' => $hours, 'refund_percentage' => $percentage]);
            }
        });
    }
}
