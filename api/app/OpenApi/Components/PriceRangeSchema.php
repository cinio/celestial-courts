<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PriceRange',
    description: 'Lowest and highest active hourly price over the active courts; null when nothing is priced.',
    nullable: true,
    properties: [
        new OA\Property(property: 'min', type: 'string', example: '300.00'),
        new OA\Property(property: 'max', type: 'string', example: '450.00'),
        new OA\Property(property: 'currency', type: 'string', example: 'PHP'),
    ],
)]
class PriceRangeSchema
{
}
