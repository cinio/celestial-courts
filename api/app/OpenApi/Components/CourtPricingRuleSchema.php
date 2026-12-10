<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CourtPricingRule',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'court_id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Weekday evening peak'),
        new OA\Property(property: 'day_of_week', type: 'integer', minimum: 1, maximum: 7, nullable: true, description: 'Null = every day.'),
        new OA\Property(property: 'start_time', type: 'string', nullable: true, example: '18:00', description: 'Null (with end_time) = all day.'),
        new OA\Property(property: 'end_time', type: 'string', nullable: true, example: '22:00'),
        new OA\Property(property: 'price', type: 'string', example: '450.00', description: 'Per hour, as a string to avoid float rounding.'),
        new OA\Property(property: 'currency', type: 'string', example: 'PHP'),
        new OA\Property(property: 'effective_from', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'effective_until', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
    ],
)]
class CourtPricingRuleSchema
{
}
