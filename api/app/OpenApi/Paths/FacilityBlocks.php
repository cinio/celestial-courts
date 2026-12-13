<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/facilities/{facility}/blocks',
    summary: 'Blocks on all courts of a facility',
    description: 'Staff who can see bookings or manage schedules. Give date, or from and to (inclusive, facility-local).',
    tags: ['Facility blocks'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(name: 'date', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        new OA\Parameter(name: 'from', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        new OA\Parameter(name: 'to', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Blocks, by start time', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/FacilityBlock')),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
    ],
)]
#[OA\Post(
    path: '/facilities/{facility}/blocks',
    summary: 'Block courts, once or every week (manage-schedules)',
    description: 'Holds courts for an event or maintenance, with no payment. With repeat_weeks > 1 the same weekday and time is blocked that many weeks; all blocks share a series_id. Times that are booked or already blocked are a 422 listing them under errors.conflicts, unless skip_conflicts is true, in which case those are left out and returned under skipped.',
    tags: ['Facility blocks'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['court_ids', 'date', 'start_time', 'end_time'], properties: [
        new OA\Property(property: 'court_ids', type: 'array', items: new OA\Items(type: 'integer')),
        new OA\Property(property: 'date', type: 'string', format: 'date', example: '2030-06-10'),
        new OA\Property(property: 'start_time', type: 'string', example: '17:00'),
        new OA\Property(property: 'end_time', type: 'string', example: '20:00'),
        new OA\Property(property: 'repeat_weeks', type: 'integer', minimum: 1, maximum: 52, default: 1),
        new OA\Property(property: 'reason', type: 'string', nullable: true, example: 'League night'),
        new OA\Property(property: 'notes', type: 'string', nullable: true),
        new OA\Property(property: 'skip_conflicts', type: 'boolean', default: false),
    ])),
    responses: [
        new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', properties: [
                new OA\Property(property: 'blocks', type: 'array', items: new OA\Items(ref: '#/components/schemas/FacilityBlock')),
                new OA\Property(property: 'skipped', type: 'array', items: new OA\Items(type: 'string')),
            ], type: 'object'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/facilities/{facility}/blocks/{block}',
    summary: 'Remove a block (manage-schedules)',
    tags: ['Facility blocks'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(name: 'block', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'scope', in: 'query', required: false, description: 'one: just this block; following: this and later ones in its series; series: the whole series.', schema: new OA\Schema(type: 'string', enum: ['one', 'following', 'series'], default: 'one')),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Removed', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', properties: [new OA\Property(property: 'removed', type: 'integer')], type: 'object'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Schema(
    schema: 'FacilityBlock',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'series_id', type: 'string', format: 'uuid', nullable: true),
        new OA\Property(property: 'series_size', type: 'integer', description: 'Blocks left in its series.'),
        new OA\Property(property: 'court', properties: [new OA\Property(property: 'id', type: 'integer'), new OA\Property(property: 'name', type: 'string')], type: 'object'),
        new OA\Property(property: 'start_at', type: 'string', example: '2030-06-10 17:00'),
        new OA\Property(property: 'end_at', type: 'string', example: '2030-06-10 20:00'),
        new OA\Property(property: 'reason', type: 'string', nullable: true),
        new OA\Property(property: 'notes', type: 'string', nullable: true),
        new OA\Property(property: 'created_by', type: 'string', nullable: true, description: 'Name of who made it.'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
class FacilityBlocks
{
}
