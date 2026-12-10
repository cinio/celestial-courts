<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CourtInput',
    required: ['sport_id', 'name'],
    properties: [
        new OA\Property(property: 'sport_id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Court A', description: 'Unique per facility and sport.'),
        new OA\Property(property: 'court_number', type: 'integer', minimum: 1, nullable: true, example: 1),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
    ],
)]
class CourtInputSchema
{
}
