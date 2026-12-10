<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Amenity>
 */
class AmenityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement([
                'Parking',
                'WiFi',
                'Showers',
                'Changing Rooms',
                'Water Station',
                'Cafeteria',
                'Air Conditioning',
            ]),
            'description' => fake()->sentence(),
            'icon' => null,
        ];
    }
}
