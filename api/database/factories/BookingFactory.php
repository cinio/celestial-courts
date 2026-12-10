<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A confirmed one-hour booking. Use at() for its time and withSlots() to
 * also write its booking_slots rows.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'booking_number' => 'CC-' . now()->format('ymd') . '-' . Str::upper(Str::random(6)),
            'user_id' => User::factory()->customer(),
            'court_id' => Court::factory(),
            'facility_id' => fn (array $attributes) => Court::find($attributes['court_id'])->facility_id,
            'start_at' => '2030-06-10 10:00:00',
            'end_at' => '2030-06-10 11:00:00',
            'status' => BookingStatus::Confirmed,
            'subtotal' => '300.00',
            'discount' => '0.00',
            'total_amount' => '300.00',
            'currency' => 'PHP',
            'price_breakdown' => [],
            'cancellation_rules' => [],
            'confirmed_at' => now(),
        ];
    }

    /**
     * @param  string  $startAt  facility-local "Y-m-d H:i"
     */
    public function at(string $startAt, int $hours = 1): static
    {
        $start = CarbonImmutable::parse($startAt);

        return $this->state([
            'start_at' => $start->format('Y-m-d H:i:s'),
            'end_at' => $start->addHours($hours)->format('Y-m-d H:i:s'),
        ]);
    }

    public function status(BookingStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function withSlots(): static
    {
        return $this->afterCreating(function (Booking $booking) {
            for ($start = CarbonImmutable::parse($booking->start_at); $start < $booking->end_at; $start = $start->addHour()) {
                BookingSlot::create(['booking_id' => $booking->id, 'court_id' => $booking->court_id, 'start_at' => $start]);
            }
        });
    }
}
