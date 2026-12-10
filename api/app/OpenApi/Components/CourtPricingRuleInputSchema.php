<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CourtPricingRuleInput',
    required: ['name', 'price'],
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Weekday evening peak'),
        new OA\Property(property: 'day_of_week', type: 'integer', minimum: 1, maximum: 7, nullable: true, example: 1),
        new OA\Property(property: 'start_time', type: 'string', nullable: true, example: '18:00'),
        new OA\Property(property: 'end_time', type: 'string', nullable: true, example: '22:00'),
        new OA\Property(property: 'price', type: 'number', minimum: 0, example: 450, description: 'Up to 2 decimals.'),
        new OA\Property(property: 'effective_from', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'effective_until', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
    ],
)]
class CourtPricingRuleInputSchema
{
}
