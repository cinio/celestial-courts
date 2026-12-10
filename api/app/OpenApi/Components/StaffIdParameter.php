<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'StaffId',
    name: 'staff',
    in: 'path',
    required: true,
    description: 'A staff membership id (not a user id). Must belong to the facility in the path, or the response is 404.',
    schema: new OA\Schema(type: 'integer'),
)]
class StaffIdParameter
{
}
