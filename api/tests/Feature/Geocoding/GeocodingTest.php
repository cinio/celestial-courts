<?php

namespace Tests\Feature\Geocoding;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeocodingTest extends TestCase
{
    use RefreshDatabase;

    private function place(string $name, string $lat, string $lon, array $address = []): array
    {
        return [
            'lat' => $lat,
            'lon' => $lon,
            'name' => $name,
            'display_name' => "{$name}, Cebu City, Central Visayas, Philippines",
            'address' => $address,
        ];
    }

    public function test_finds_places_with_short_labels_and_caches_them(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([
            $this->place('SM Seaside City Cebu', '10.2817', '123.8810', ['suburb' => 'Mambaling', 'city' => 'Cebu City']),
            $this->place('SM Seaside City Cebu', '10.2818', '123.8811', ['suburb' => 'Mambaling', 'city' => 'Cebu City']),
        ])]);
        $this->actingAsCustomer();

        $this->getJson('/api/geocode?q=SM%20Seaside')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.label', 'SM Seaside City Cebu, Mambaling, Cebu City')
            ->assertJsonPath('data.0.lat', 10.2817)
            ->assertJsonPath('data.0.lng', 123.881);

        $this->getJson('/api/geocode?q=sm%20seaside')->assertOk()->assertJsonCount(1, 'data');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request['countrycodes'] === 'ph'
            && $request['q'] === 'SM Seaside'
            && str_starts_with($request->header('User-Agent')[0], 'CelestialCourts'));
    }

    public function test_an_unknown_street_falls_back_to_the_area(): void
    {
        Http::fake(fn (Request $request) => Http::response(
            $request['q'] === 'Banawa, Cebu City, Cebu' ? [$this->place('Banawa', '10.3070', '123.8780')] : [],
        ));
        $this->actingAsOwner();

        $this->getJson('/api/geocode?q=' . urlencode('2353 Santol St, Banawa, Cebu City, Cebu'))
            ->assertOk()
            ->assertJsonPath('data.0.label', 'Banawa')
            ->assertJsonPath('data.0.lat', 10.307);
    }

    public function test_service_errors_return_nothing_and_are_not_cached(): void
    {
        Http::fakeSequence()->push('busy', 503)->push([$this->place('IT Park', '10.3300', '123.9050')]);
        $this->actingAsCustomer();

        $this->getJson('/api/geocode?q=IT%20Park')->assertOk()->assertJsonPath('data', []);
        $this->getJson('/api/geocode?q=IT%20Park')->assertOk()->assertJsonPath('data.0.label', 'IT Park');
    }

    public function test_needs_a_query_and_a_sign_in(): void
    {
        Http::fake();

        $this->getJson('/api/geocode?q=SM')->assertUnauthorized();
        $this->actingAsCustomer();
        $this->getJson('/api/geocode?q=SM')->assertUnprocessable()->assertJsonValidationErrors('q');
        Http::assertNothingSent();
    }
}
