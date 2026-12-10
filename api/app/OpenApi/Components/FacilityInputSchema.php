<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'FacilityInput',
    required: ['name', 'address', 'city', 'province', 'postal_code'],
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Sunrise Badminton Hub'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'address', type: 'string', maxLength: 255, example: '123 Rizal Ave'),
        new OA\Property(property: 'city', type: 'string', maxLength: 100, example: 'Makati'),
        new OA\Property(property: 'province', type: 'string', maxLength: 100, example: 'Metro Manila'),
        new OA\Property(property: 'postal_code', type: 'string', maxLength: 20, example: '1200'),
        new OA\Property(property: 'latitude', type: 'number', minimum: -90, maximum: 90, nullable: true, example: 14.5547),
        new OA\Property(property: 'longitude', type: 'number', minimum: -180, maximum: 180, nullable: true, example: 121.0244),
        new OA\Property(property: 'phone', type: 'string', maxLength: 20, nullable: true),
        new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
    ],
)]
class FacilityInputSchema
{
}
