<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'CourtId',
    name: 'court',
    in: 'path',
    required: true,
    schema: new OA\Schema(type: 'integer'),
)]
class CourtIdParameter
{
}
