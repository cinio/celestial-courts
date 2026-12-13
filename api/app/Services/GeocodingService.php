<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Turns a place name or address into coordinates, using OpenStreetMap's
 * Nominatim (config services.geocoding). Results are cached, and calls to
 * Nominatim are kept to one a second across the whole app, as its usage
 * policy asks. Only the typed text is sent, never who typed it.
 */
class GeocodingService
{
    private const MAX_RESULTS = 5;

    /**
     * Places matching $query, best first. When nothing matches an address
     * ("2353 Santol St, Banawa, Cebu City"), the most specific part is
     * dropped and it tries again ("Banawa, Cebu City"), so an owner still
     * gets the area when the street is not on the map.
     *
     * @return list<array{label: string, address: string, lat: float, lng: float}>
     */
    public function search(string $query): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $query)), fn (string $part) => $part !== ''));

        while ($parts !== []) {
            $places = $this->lookup(implode(', ', $parts));

            if ($places !== [] || count($parts) <= 2) {
                return $places;
            }

            array_shift($parts);
        }

        return [];
    }

    /**
     * @return list<array{label: string, address: string, lat: float, lng: float}>
     */
    private function lookup(string $query): array
    {
        $key = 'geocode:' . sha1(mb_strtolower($query));

        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        $places = $this->fetch($query);

        if ($places !== null) {
            Cache::put($key, $places, now()->addDays(config('services.geocoding.cache_days')));
        }

        return $places ?? [];
    }

    /**
     * Null when the service could not be reached (not cached, so it is
     * tried again next time).
     *
     * @return list<array{label: string, address: string, lat: float, lng: float}>|null
     */
    private function fetch(string $query): ?array
    {
        // One request a second for the whole app; wait up to ~2 s for a turn.
        for ($try = 0; !RateLimiter::attempt('geocoding:upstream', 1, fn () => true, 1); $try++) {
            if ($try >= 8) {
                return null;
            }
            usleep(250_000);
        }

        try {
            $response = Http::withHeaders(['User-Agent' => config('services.geocoding.user_agent')])
                ->timeout(8)
                ->get(config('services.geocoding.url'), [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'countrycodes' => config('services.geocoding.country_codes'),
                    'limit' => self::MAX_RESULTS,
                ]);
        } catch (Throwable $e) {
            Log::warning('Geocoding failed', ['error' => $e->getMessage()]);

            return null;
        }

        if (!$response->successful()) {
            Log::warning('Geocoding failed', ['status' => $response->status()]);

            return null;
        }

        $places = [];

        foreach ((array) $response->json() as $result) {
            if (!isset($result['lat'], $result['lon'])) {
                continue;
            }

            $label = $this->label($result);
            $places[$label] ??= [
                'label' => $label,
                'address' => (string) ($result['display_name'] ?? $label),
                'lat' => round((float) $result['lat'], 7),
                'lng' => round((float) $result['lon'], 7),
            ];
        }

        return array_values($places);
    }

    /**
     * A short name: the place, then its area and city, e.g.
     * "SM Seaside City Cebu, Mambaling, Cebu City".
     */
    private function label(array $result): string
    {
        $address = $result['address'] ?? [];
        $parts = [
            $result['name'] ?? null,
            $address['road'] ?? null,
            $address['suburb'] ?? $address['village'] ?? $address['quarter'] ?? $address['neighbourhood'] ?? null,
            $address['city'] ?? $address['town'] ?? $address['municipality'] ?? null,
        ];

        $parts = array_values(array_unique(array_filter($parts, fn ($part) => is_string($part) && $part !== '')));

        if ($parts === []) {
            return implode(', ', array_slice(explode(', ', (string) ($result['display_name'] ?? '')), 0, 3));
        }

        return implode(', ', array_slice($parts, 0, 3));
    }
}
