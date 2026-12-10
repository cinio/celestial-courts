<?php

namespace Tests\Feature\Facility;

use App\Models\Court;
use App\Models\CourtPricingRule;
use App\Models\Facility;
use App\Models\FacilityOperatingHour;
use App\Models\Sport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsBookableCourts;
use Tests\TestCase;

class FacilitySearchTest extends TestCase
{
    use BuildsBookableCourts;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeLocalTime();
        $this->actingAsCustomer();
    }

    private function names(string $query = ''): array
    {
        return array_column($this->getJson("/api/facilities{$query}")->assertOk()->json('data'), 'name');
    }

    public function test_search_lists_active_facilities_paginated(): void
    {
        Facility::factory()->create(['name' => 'Bravo Courts']);
        Facility::factory()->create(['name' => 'Alpha Courts']);
        Facility::factory()->create(['name' => 'Hidden Courts', 'is_active' => false]);

        $this->getJson('/api/facilities?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Alpha Courts')
            ->assertJsonPath('meta', ['current_page' => 1, 'per_page' => 1, 'total' => 2, 'last_page' => 2]);

        $this->assertSame(['Bravo Courts'], $this->names('?per_page=1&page=2'));
        $this->getJson('/api/facilities?per_page=51')->assertUnprocessable();
    }

    public function test_search_filters_by_name_city_and_sport(): void
    {
        $tennis = Sport::factory()->create();
        $badminton = Sport::factory()->create();
        $smash = Facility::factory()->create(['name' => 'Smash Arena', 'city' => 'Cebu City']);
        Court::factory()->for($smash)->create(['sport_id' => $badminton->id]);
        $ace = Facility::factory()->create(['name' => 'Ace Club', 'city' => 'Makati']);
        Court::factory()->for($ace)->create(['sport_id' => $tennis->id]);
        Court::factory()->for($ace)->create(['sport_id' => $badminton->id, 'is_active' => false]);

        $this->assertSame(['Smash Arena'], $this->names('?q=smash'));
        $this->assertSame(['Ace Club'], $this->names('?city=Makati'));
        $this->assertSame(['Smash Arena'], $this->names("?sport_id={$badminton->id}"));
        $this->assertSame([], $this->names("?sport_id={$tennis->id}&city=Cebu%20City"));
    }

    public function test_search_near_a_point_sorts_by_distance(): void
    {
        // Around Makati (14.5547, 121.0244).
        Facility::factory()->create(['name' => 'Far', 'latitude' => 14.6760, 'longitude' => 121.0437]);   // ~13.6 km
        Facility::factory()->create(['name' => 'Near', 'latitude' => 14.5600, 'longitude' => 121.0300]);  // ~0.8 km
        Facility::factory()->create(['name' => 'Cebu', 'latitude' => 10.3157, 'longitude' => 123.8854]);

        $response = $this->getJson('/api/facilities?lat=14.5547&lng=121.0244&radius_km=20')->assertOk();

        $this->assertSame(['Near', 'Far'], array_column($response->json('data'), 'name'));
        $this->assertEqualsWithDelta(0.84, $response->json('data.0.distance_km'), 0.05);
        $this->assertEqualsWithDelta(13.6, $response->json('data.1.distance_km'), 0.3);

        $this->assertSame(['Near'], $this->names('?lat=14.5547&lng=121.0244&radius_km=5'));
        $this->getJson('/api/facilities?lat=14.5547')->assertUnprocessable()->assertJsonValidationErrors('lng');
    }

    public function test_search_by_date_keeps_facilities_with_a_free_slot(): void
    {
        $this->bookableCourt($this->bookableFacility(attributes: ['name' => 'Open Monday']));
        $closed = $this->bookableCourt($this->bookableFacility(attributes: ['name' => 'Closed Monday']));
        FacilityOperatingHour::where('facility_id', $closed->facility_id)->where('day_of_week', 1)
            ->update(['is_closed' => true, 'open_time' => null, 'close_time' => null]);
        Facility::factory()->create(['name' => 'No courts']);

        $this->assertSame(['Open Monday'], $this->names('?date=' . self::NEXT_MONDAY));
        $this->assertSame(['Closed Monday', 'Open Monday'], $this->names('?date=2030-06-11'));
        $this->getJson('/api/facilities?date=2030-06-01')->assertUnprocessable();
    }

    public function test_results_show_the_price_range(): void
    {
        $court = $this->bookableCourt($this->bookableFacility(attributes: ['name' => 'Priced']), '250.00');
        CourtPricingRule::factory()->for($court)->create(['name' => 'Peak', 'start_time' => '18:00', 'end_time' => '22:00', 'price' => 400]);
        CourtPricingRule::factory()->for($court)->create(['name' => 'Off', 'day_of_week' => 2, 'price' => 999, 'is_active' => false]);
        Facility::factory()->create(['name' => 'Unpriced']);

        $this->getJson('/api/facilities')
            ->assertOk()
            ->assertJsonPath('data.0.price_range', ['min' => '250.00', 'max' => '400.00', 'currency' => 'PHP'])
            ->assertJsonPath('data.1.price_range', null);
    }

    public function test_detail_shows_sports_price_range_and_cancellation_policy(): void
    {
        $facility = $this->bookableFacility();
        $court = $this->bookableCourt($facility);

        $this->getJson("/api/facilities/{$facility->id}")
            ->assertOk()
            ->assertJsonPath('data.sports.0.id', $court->sport_id)
            ->assertJsonPath('data.price_range.min', '300.00')
            ->assertJsonPath('data.cancellation_policy.is_default', true)
            ->assertJsonCount(2, 'data.cancellation_policy.rules');
    }
}
