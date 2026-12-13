<?php

namespace Tests\Feature\Facility;

use App\Models\Booking;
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

    public function test_search_text_matches_the_area_city_and_province(): void
    {
        Facility::factory()->create(['name' => 'MetroSports', 'address' => 'Salinas Drive, Lahug', 'city' => 'Cebu City', 'province' => 'Cebu']);
        Facility::factory()->create(['name' => 'Ace Club', 'address' => 'Ayala Ave', 'city' => 'Makati', 'province' => 'Metro Manila']);
        Facility::factory()->create(['name' => 'Hidden Lahug Courts', 'address' => 'Lahug', 'city' => 'Cebu City', 'is_active' => false]);

        $this->assertSame(['MetroSports'], $this->names('?q=lahug'));
        $this->assertSame(['Ace Club'], $this->names('?q=makati'));
        $this->assertSame(['Ace Club'], $this->names('?q=metro%20manila'));
        $this->assertSame(['MetroSports'], $this->names('?q=metro&city=Cebu%20City'));
    }

    public function test_cities_list_where_facilities_are(): void
    {
        Facility::factory()->count(2)->create(['city' => 'Cebu City', 'province' => 'Cebu']);
        Facility::factory()->create(['city' => 'Makati', 'province' => 'Metro Manila']);
        Facility::factory()->create(['city' => 'Davao City', 'is_active' => false]);

        $this->getJson('/api/facilities/cities')
            ->assertOk()
            ->assertJsonPath('data', [
                ['city' => 'Cebu City', 'province' => 'Cebu', 'facilities_count' => 2],
                ['city' => 'Makati', 'province' => 'Metro Manila', 'facilities_count' => 1],
            ]);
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

    public function test_search_by_time_lists_courts_free_for_the_whole_range(): void
    {
        $sport = Sport::factory()->create(['name' => 'Badminton']);

        // Two courts: one free 17:00-20:00, one booked 18:00-19:00.
        $both = $this->bookableFacility(attributes: ['name' => 'Both Courts']);
        $free = $this->bookableCourt($both);
        $busy = $this->bookableCourt($both);
        $free->update(['sport_id' => $sport->id, 'name' => 'Court 1']);
        $busy->update(['sport_id' => $sport->id, 'name' => 'Court 2']);
        CourtPricingRule::factory()->for($free)->create(['name' => 'Peak', 'start_time' => '18:00', 'end_time' => '22:00', 'price' => 450]);
        Booking::factory()->for($busy)->at('2030-06-10 18:00')->create();

        // A facility whose only court is booked in the middle of the range.
        $taken = $this->bookableCourt($this->bookableFacility(attributes: ['name' => 'Taken Courts']));
        Booking::factory()->for($taken)->at('2030-06-10 19:00')->create();

        // A facility that closes at 19:00.
        $this->bookableCourt($this->bookableFacility(close: '19:00', attributes: ['name' => 'Early Close']));

        $this->getJson('/api/facilities?date=' . self::NEXT_MONDAY . '&start_time=17:00&end_time=20:00')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Both Courts')
            ->assertJsonCount(1, 'data.0.available_courts')
            ->assertJsonPath('data.0.available_courts.0', [
                'id' => $free->id,
                'name' => 'Court 1',
                'court_number' => $free->court_number,
                'image_url' => null,
                'sport' => ['id' => $sport->id, 'name' => 'Badminton'],
                'start_at' => '2030-06-10 17:00',
                'end_at' => '2030-06-10 20:00',
                'total_price' => '1200.00',
                'currency' => 'PHP',
            ]);

        // A shorter range fits more places.
        $this->assertSame(
            ['Both Courts', 'Early Close', 'Taken Courts'],
            $this->names('?date=' . self::NEXT_MONDAY . '&start_time=17:00&end_time=18:00'),
        );
        $this->getJson('/api/facilities?date=' . self::NEXT_MONDAY . '&start_time=17:00&end_time=18:00')
            ->assertJsonCount(2, 'data.0.available_courts');

        // Without a time range there is no available_courts.
        $this->getJson('/api/facilities?date=' . self::NEXT_MONDAY)->assertJsonMissingPath('data.0.available_courts');
    }

    public function test_results_and_my_facilities_show_the_cover_image(): void
    {
        $owner = $this->actingAsOwner();
        $facility = $this->facilityOwnedBy($owner, ['name' => 'Photo Courts']);
        $facility->images()->create(['image_url' => 'facilities/1/side.jpg', 'sort_order' => 1, 'is_primary' => false]);
        $cover = $facility->images()->create(['image_url' => 'facilities/1/front.jpg', 'sort_order' => 2, 'is_primary' => true]);
        Facility::factory()->create(['name' => 'Plain Courts']);

        $this->getJson('/api/facilities')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Photo Courts')
            ->assertJsonPath('data.0.cover_image.id', $cover->id)
            ->assertJsonPath('data.0.cover_image.url', $cover->url())
            ->assertJsonPath('data.1.cover_image', null);

        $this->getJson('/api/facilities?mine=1')->assertJsonPath('data.0.cover_image.id', $cover->id);
    }

    public function test_search_by_time_respects_the_sport(): void
    {
        $tennis = Sport::factory()->create();
        $court = $this->bookableCourt($this->bookableFacility(attributes: ['name' => 'Mixed']));

        $this->assertSame(['Mixed'], $this->names('?date=' . self::NEXT_MONDAY . "&start_time=10:00&end_time=12:00&sport_id={$court->sport_id}"));
        $this->assertSame([], $this->names('?date=' . self::NEXT_MONDAY . "&start_time=10:00&end_time=12:00&sport_id={$tennis->id}"));
    }

    public function test_search_by_time_is_validated(): void
    {
        $url = '/api/facilities?';

        $this->getJson($url . 'start_time=17:00&end_time=20:00')->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->getJson($url . 'date=' . self::NEXT_MONDAY . '&start_time=17:00')->assertUnprocessable()->assertJsonValidationErrors('end_time');
        $this->getJson($url . 'date=' . self::NEXT_MONDAY . '&start_time=20:00&end_time=17:00')->assertUnprocessable()->assertJsonValidationErrors('end_time');
        $this->getJson($url . 'date=' . self::NEXT_MONDAY . '&start_time=5pm&end_time=8pm')->assertUnprocessable()->assertJsonValidationErrors(['start_time', 'end_time']);
        $this->getJson($url . 'date=' . self::NEXT_MONDAY . '&start_time=08:00&end_time=15:00')
            ->assertUnprocessable()
            ->assertJsonPath('errors.end_time.0', 'Search at most 6 hours at a time.');
        $this->getJson($url . 'date=' . self::NEXT_MONDAY . '&start_time=08:00&end_time=14:00')->assertOk();
    }
}
