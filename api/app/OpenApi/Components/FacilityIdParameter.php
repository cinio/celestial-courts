<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'FacilityId',
    name: 'facility',
    in: 'path',
    required: true,
    schema: new OA\Schema(type: 'integer'),
)]
class FacilityIdParameter
{
}
