<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/facilities/{facility}/operating-hours/{operating_hour}',
    summary: 'Get one day',
    tags: ['Operating hours'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/OperatingHourId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Found',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/OperatingHour'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/facilities/{facility}/operating-hours/{operating_hour}',
    summary: 'Change one day (owner, or staff with manage-schedules)',
    description: 'Send null times to close the day.',
    tags: ['Operating hours'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/OperatingHourId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
        new OA\Property(property: 'open_time', type: 'string', nullable: true, example: '08:00'),
        new OA\Property(property: 'close_time', type: 'string', nullable: true, example: '22:00'),
    ])),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/OperatingHour'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/facilities/{facility}/operating-hours/{operating_hour}',
    summary: 'Delete one day (owner, or staff with manage-schedules)',
    description: 'A day without a row counts as closed.',
    tags: ['Operating hours'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/OperatingHourId')],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
class OperatingHours
{
}
