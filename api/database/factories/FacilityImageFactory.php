<?php

namespace Database\Factories;

use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FacilityImage>
 */
class FacilityImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'facility_id' => Facility::factory(),
            'image_url' => 'facilities/' . fake()->uuid() . '.jpg',
            'alt_text' => fake()->sentence(3),
            'sort_order' => 1,
            'is_primary' => false,
        ];
    }
}
