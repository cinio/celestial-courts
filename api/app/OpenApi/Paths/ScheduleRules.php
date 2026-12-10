<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/courts/{court}/schedule-rules/{schedule_rule}',
    summary: 'Get one rule',
    tags: ['Court schedule rules'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId'), new OA\Parameter(ref: '#/components/parameters/ScheduleRuleId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Found',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/CourtScheduleRule'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/courts/{court}/schedule-rules/{schedule_rule}',
    summary: 'Update one rule (owner, or staff with manage-schedules)',
    tags: ['Court schedule rules'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId'), new OA\Parameter(ref: '#/components/parameters/ScheduleRuleId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['day_of_week', 'start_time', 'end_time'], properties: [
        new OA\Property(property: 'day_of_week', type: 'integer', minimum: 1, maximum: 7, example: 1, description: 'One rule per day per court.'),
        new OA\Property(property: 'start_time', type: 'string', example: '08:00'),
        new OA\Property(property: 'end_time', type: 'string', example: '20:00'),
        new OA\Property(property: 'effective_from', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'effective_until', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean'),
    ])),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/CourtScheduleRule'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/courts/{court}/schedule-rules/{schedule_rule}',
    summary: 'Delete one rule (owner, or staff with manage-schedules)',
    tags: ['Court schedule rules'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId'), new OA\Parameter(ref: '#/components/parameters/ScheduleRuleId')],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
class ScheduleRules
{
}
