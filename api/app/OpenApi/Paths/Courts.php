<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/facilities/{facility}/courts',
    summary: 'List a facility\'s courts',
    tags: ['Courts'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Courts, by court number then name',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Court')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/facilities/{facility}/courts',
    summary: 'Add a court (owner, or staff with manage-courts)',
    tags: ['Courts'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CourtInput')),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Created',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Court'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/courts/{court}',
    summary: 'Get a court',
    tags: ['Courts'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'The court',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Court'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/courts/{court}',
    summary: 'Update a court (owner, or staff with manage-courts)',
    description: 'A court cannot be moved to another facility.',
    tags: ['Courts'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CourtInput')),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Court'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/courts/{court}',
    summary: 'Delete a court (owner, or staff with manage-courts)',
    tags: ['Courts'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId')],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Get(
    path: '/courts/{court}/schedule-rules',
    summary: 'List a court\'s schedule rules',
    tags: ['Court schedule rules'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Rules, Monday first',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/CourtScheduleRule')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/courts/{court}/schedule-rules',
    summary: 'Save schedule rules (owner, or staff with manage-schedules)',
    description: 'Creates or replaces the rule for each day sent; other days are left alone. Times use HH:MM.',
    tags: ['Court schedule rules'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId')],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['schedules'],
            properties: [
                new OA\Property(
                    property: 'schedules',
                    type: 'array',
                    minItems: 1,
                    maxItems: 7,
                    items: new OA\Items(
                        required: ['day_of_week', 'start_time', 'end_time'],
                        properties: [
                            new OA\Property(property: 'day_of_week', type: 'integer', minimum: 1, maximum: 7, example: 1),
                            new OA\Property(property: 'start_time', type: 'string', example: '08:00'),
                            new OA\Property(property: 'end_time', type: 'string', example: '20:00'),
                            new OA\Property(property: 'effective_from', type: 'string', format: 'date', nullable: true),
                            new OA\Property(property: 'effective_until', type: 'string', format: 'date', nullable: true),
                            new OA\Property(property: 'is_active', type: 'boolean', example: true),
                        ],
                    ),
                ),
            ],
        ),
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'All of the court\'s rules after saving',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/CourtScheduleRule')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
class Courts
{
}
