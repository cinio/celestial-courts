<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/facilities',
    summary: 'Search facilities (or list your own with mine=1)',
    description: 'Active facilities, paginated. With lat/lng: within radius_km, nearest first, with distance_km. With date: only facilities with at least one free slot that day (for sport_id, if given). With date, start_time and end_time: only facilities with a court free for that whole range; each lists those courts in available_courts with the total price. With mine=1: every facility you own or work at as active staff, unpaginated (no meta) and including inactive ones.',
    tags: ['Facilities'],
    parameters: [
        new OA\Parameter(name: 'mine', in: 'query', required: false, description: 'Set to 1 to list only facilities you own or work at. Other filters are ignored.', schema: new OA\Schema(type: 'boolean')),
        new OA\Parameter(name: 'q', in: 'query', required: false, description: 'Part of the name, address (street or area, e.g. Lahug), city or province', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'city', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: 'Makati')),
        new OA\Parameter(name: 'sport_id', in: 'query', required: false, description: 'Has an active court for this sport', schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'lat', in: 'query', required: false, description: 'Required with lng', schema: new OA\Schema(type: 'number', example: 14.5547)),
        new OA\Parameter(name: 'lng', in: 'query', required: false, description: 'Required with lat', schema: new OA\Schema(type: 'number', example: 121.0244)),
        new OA\Parameter(name: 'radius_km', in: 'query', required: false, schema: new OA\Schema(type: 'number', default: 10, minimum: 0.5, maximum: 100)),
        new OA\Parameter(name: 'date', in: 'query', required: false, description: 'YYYY-MM-DD, today to 60 days ahead', schema: new OA\Schema(type: 'string', format: 'date')),
        new OA\Parameter(name: 'start_time', in: 'query', required: false, description: 'HH:MM, with end_time and date: only facilities with a court free for the whole range (at most 6 hours), listed in available_courts', schema: new OA\Schema(type: 'string', example: '17:00')),
        new OA\Parameter(name: 'end_time', in: 'query', required: false, description: 'HH:MM, after start_time', schema: new OA\Schema(type: 'string', example: '20:00')),
        new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1)),
        new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 20, maximum: 50)),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Facilities, by name (or by distance with lat/lng)',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Facility')),
                new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta', description: 'Absent with mine=1'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/facilities/cities',
    summary: 'Cities that have facilities, for the area filter',
    description: 'Customers: cities with active facilities. Owners and staff: cities of the facilities they run. Most facilities first. Pass a city as the city filter of GET /facilities.',
    tags: ['Facilities'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'OK',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(properties: [
                    new OA\Property(property: 'city', type: 'string', example: 'Cebu City'),
                    new OA\Property(property: 'province', type: 'string', nullable: true, example: 'Cebu'),
                    new OA\Property(property: 'facilities_count', type: 'integer', example: 9),
                ])),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
    ],
)]
#[OA\Post(
    path: '/facilities',
    summary: 'Create a facility (facility owner)',
    description: 'The signed-in user becomes the owner.',
    tags: ['Facilities'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/FacilityInput')),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Created',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Facility'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}',
    summary: 'Get a facility with its courts, images, hours, amenities, sports, price range and cancellation policy',
    tags: ['Facilities'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'The facility',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/FacilityDetail'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/facilities/{facility}',
    summary: 'Update a facility (owner)',
    tags: ['Facilities'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(allOf: [
            new OA\Schema(ref: '#/components/schemas/FacilityInput'),
            new OA\Schema(properties: [
                new OA\Property(property: 'is_active', type: 'boolean'),
            ]),
        ]),
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Facility'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/facilities/{facility}',
    summary: 'Delete a facility (owner)',
    tags: ['Facilities'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}/operating-hours',
    summary: 'Get operating hours',
    tags: ['Operating hours'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'One row per saved day, Monday first',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/OperatingHour')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/facilities/{facility}/operating-hours',
    summary: 'Save the whole week (owner, or staff with manage-schedules)',
    description: 'Send all seven days. A day with null open/close times is closed. Times use HH:MM.',
    tags: ['Operating hours'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            type: 'array',
            minItems: 7,
            maxItems: 7,
            items: new OA\Items(
                required: ['day_of_week'],
                properties: [
                    new OA\Property(property: 'day_of_week', type: 'integer', minimum: 1, maximum: 7),
                    new OA\Property(property: 'open_time', type: 'string', nullable: true, example: '08:00'),
                    new OA\Property(property: 'close_time', type: 'string', nullable: true, example: '22:00'),
                ],
            ),
            example: [
                ['day_of_week' => 1, 'open_time' => '08:00', 'close_time' => '22:00'],
                ['day_of_week' => 2, 'open_time' => '08:00', 'close_time' => '22:00'],
                ['day_of_week' => 3, 'open_time' => '08:00', 'close_time' => '22:00'],
                ['day_of_week' => 4, 'open_time' => '08:00', 'close_time' => '22:00'],
                ['day_of_week' => 5, 'open_time' => '08:00', 'close_time' => '23:00'],
                ['day_of_week' => 6, 'open_time' => '07:00', 'close_time' => '23:00'],
                ['day_of_week' => 7, 'open_time' => null, 'close_time' => null],
            ],
        ),
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Saved',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Operating hours saved successfully.'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/OperatingHour')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
class Facilities
{
}
