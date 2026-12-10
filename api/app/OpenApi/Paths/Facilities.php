<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/facilities',
    summary: 'List facilities',
    tags: ['Facilities'],
    parameters: [
        new OA\Parameter(name: 'mine', in: 'query', required: false, description: 'Set to 1 to list only facilities you own or work at as active staff.', schema: new OA\Schema(type: 'boolean')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Facilities, by name',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Facility')),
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
    summary: 'Get a facility with its courts, images, hours and amenities',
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
            new OA\Schema(properties: [new OA\Property(property: 'is_active', type: 'boolean')]),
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
