<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\Sport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Court>
 */
class CourtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'facility_id' => Facility::factory(),
            'sport_id' => Sport::factory(),
            'name' => 'Court ' . fake()->numberBetween(1, 20),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
