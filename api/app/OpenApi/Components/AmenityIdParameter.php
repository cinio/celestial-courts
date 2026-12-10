<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'AmenityId',
    name: 'amenity',
    in: 'path',
    required: true,
    schema: new OA\Schema(type: 'integer'),
)]
class AmenityIdParameter
{
}
