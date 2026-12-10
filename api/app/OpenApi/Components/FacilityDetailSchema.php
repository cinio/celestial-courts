<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'FacilityDetail',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/Facility'),
        new OA\Schema(properties: [
            new OA\Property(property: 'images', type: 'array', items: new OA\Items(ref: '#/components/schemas/FacilityImage')),
            new OA\Property(property: 'amenities', type: 'array', items: new OA\Items(ref: '#/components/schemas/Amenity')),
            new OA\Property(property: 'courts', type: 'array', items: new OA\Items(ref: '#/components/schemas/Court')),
            new OA\Property(property: 'operating_hours', type: 'array', items: new OA\Items(ref: '#/components/schemas/OperatingHour')),
        ]),
    ],
)]
class FacilityDetailSchema
{
}
