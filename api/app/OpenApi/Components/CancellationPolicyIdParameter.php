<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'CancellationPolicyId',
    name: 'cancellation_policy',
    in: 'path',
    required: true,
    description: 'Must belong to the facility in the path, or the response is 404.',
    schema: new OA\Schema(type: 'integer'),
)]
class CancellationPolicyIdParameter
{
}
