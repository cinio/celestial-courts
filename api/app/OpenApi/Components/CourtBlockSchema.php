<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CourtBlock',
    description: 'A time the court cannot be booked. Times are facility-local (Asia/Manila), "YYYY-MM-DD HH:MM", no offset.',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'court_id', type: 'integer', example: 1),
        new OA\Property(property: 'start_at', type: 'string', example: '2027-01-05 08:00'),
        new OA\Property(property: 'end_at', type: 'string', example: '2027-01-05 12:00'),
        new OA\Property(property: 'reason', type: 'string', nullable: true, example: 'Resurfacing'),
        new OA\Property(property: 'notes', type: 'string', nullable: true),
        new OA\Property(property: 'created_by', type: 'integer', nullable: true, example: 2),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
)]
class CourtBlockSchema
{
}
