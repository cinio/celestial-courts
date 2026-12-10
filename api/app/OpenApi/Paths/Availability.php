<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/courts/{court}/availability',
    summary: 'A court\'s slots for one date',
    description: 'Slots run from the facility\'s opening time (narrowed by the court\'s schedule rule for that weekday) in slot_minutes steps. A closed day returns no slots.',
    tags: ['Availability'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/CourtId'),
        new OA\Parameter(name: 'date', in: 'query', required: true, description: 'YYYY-MM-DD, today to 60 days ahead (facility-local)', schema: new OA\Schema(type: 'string', format: 'date')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'The slots',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', properties: [
                    new OA\Property(property: 'date', type: 'string', format: 'date'),
                    new OA\Property(property: 'court_id', type: 'integer'),
                    new OA\Property(property: 'slots', type: 'array', items: new OA\Items(ref: '#/components/schemas/AvailabilitySlot')),
                ], type: 'object'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}/availability',
    summary: 'Every active court\'s slots for one date',
    tags: ['Availability'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(name: 'date', in: 'query', required: true, description: 'YYYY-MM-DD, today to 60 days ahead (facility-local)', schema: new OA\Schema(type: 'string', format: 'date')),
        new OA\Parameter(name: 'sport_id', in: 'query', required: false, description: 'Only courts of this sport', schema: new OA\Schema(type: 'integer')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Courts by court number, each with its slots',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', properties: [
                    new OA\Property(property: 'date', type: 'string', format: 'date'),
                    new OA\Property(property: 'facility_id', type: 'integer'),
                    new OA\Property(property: 'courts', type: 'array', items: new OA\Items(properties: [
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'court_number', type: 'integer', nullable: true),
                        new OA\Property(property: 'sport', properties: [
                            new OA\Property(property: 'id', type: 'integer'),
                            new OA\Property(property: 'name', type: 'string'),
                        ], type: 'object', nullable: true),
                        new OA\Property(property: 'slots', type: 'array', items: new OA\Items(ref: '#/components/schemas/AvailabilitySlot')),
                    ])),
                ], type: 'object'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
class Availability
{
}
