<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CancellationPolicy',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'facility_id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Standard'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'is_default', type: 'boolean', example: true),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'rules', type: 'array', items: new OA\Items(ref: '#/components/schemas/CancellationPolicyRule'), description: 'Largest hours_before_booking first.'),
    ],
)]
class CancellationPolicySchema
{
}
