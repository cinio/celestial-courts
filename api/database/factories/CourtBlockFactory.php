<?php

namespace Database\Factories;

use App\Models\Court;
use App\Support\LocalTime;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CourtBlock>
 */
class CourtBlockFactory extends Factory
{
    public function definition(): array
    {
        $start = LocalTime::now()->addDays(fake()->numberBetween(1, 30))->setTime(fake()->numberBetween(6, 18), 0);

        return [
            'court_id' => Court::factory(),
            'start_at' => $start->format(LocalTime::FORMAT),
            'end_at' => $start->addHours(2)->format(LocalTime::FORMAT),
            'reason' => 'Maintenance',
            'notes' => null,
        ];
    }
}
