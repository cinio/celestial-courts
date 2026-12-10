<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Court',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'facility_id', type: 'integer', example: 1),
        new OA\Property(property: 'sport_id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Court A'),
        new OA\Property(property: 'court_number', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'image_url', type: 'string', format: 'uri', nullable: true, description: 'The court\'s photo, or null.'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'sport', ref: '#/components/schemas/Sport'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
)]
class CourtSchema
{
}
