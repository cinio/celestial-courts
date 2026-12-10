<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CourtBlockInput',
    required: ['start_at', 'end_at'],
    properties: [
        new OA\Property(property: 'start_at', type: 'string', example: '2027-01-05 08:00', description: 'Facility-local "YYYY-MM-DD HH:MM".'),
        new OA\Property(property: 'end_at', type: 'string', example: '2027-01-05 12:00', description: 'After start_at, and in the future.'),
        new OA\Property(property: 'reason', type: 'string', maxLength: 255, nullable: true),
        new OA\Property(property: 'notes', type: 'string', nullable: true),
    ],
)]
class CourtBlockInputSchema
{
}
