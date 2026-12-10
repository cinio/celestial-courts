<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Amenity',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Parking'),
        new OA\Property(property: 'slug', type: 'string', example: 'parking'),
    ],
)]
class AmenitySchema
{
}
