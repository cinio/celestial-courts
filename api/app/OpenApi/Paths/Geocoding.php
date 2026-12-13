<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/geocode',
    summary: 'Find places by name or address, with coordinates',
    description: 'For searching near a place (pass lat/lng to GET /facilities) and for a facility\'s latitude/longitude from its address. Uses OpenStreetMap (Nominatim), limited to the Philippines; results are cached. When an address has no match, its first part (the street) is dropped and it tries again. An empty list when nothing matches or the map service is unavailable. Rate limited to 30 a minute per user.',
    tags: ['Geocoding'],
    parameters: [
        new OA\Parameter(name: 'q', in: 'query', required: true, description: 'A place name or an address', schema: new OA\Schema(type: 'string', minLength: 3, maxLength: 200, example: 'IT Park Cebu')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Places, best match first (at most 5)',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(properties: [
                    new OA\Property(property: 'label', type: 'string', example: 'Cebu I.T. Park, Kasambagan, Cebu City'),
                    new OA\Property(property: 'address', type: 'string', description: 'The full address'),
                    new OA\Property(property: 'lat', type: 'number', example: 10.3307983),
                    new OA\Property(property: 'lng', type: 'number', example: 123.9068258),
                ])),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
        new OA\Response(response: 429, description: 'Too many searches; try again in a minute'),
    ],
)]
class Geocoding
{
}
