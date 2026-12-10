<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'FacilityImage',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'facility_id', type: 'integer', example: 1),
        new OA\Property(property: 'url', type: 'string', example: 'http://localhost:8081/storage/facilities/1/abc.jpg'),
        new OA\Property(property: 'alt_text', type: 'string', nullable: true),
        new OA\Property(property: 'sort_order', type: 'integer', example: 1, description: 'Position, 1-based, no gaps.'),
        new OA\Property(property: 'is_primary', type: 'boolean', example: true),
    ],
)]
class FacilityImageSchema
{
}
