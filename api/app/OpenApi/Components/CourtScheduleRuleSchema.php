<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CourtScheduleRule',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'court_id', type: 'integer', example: 1),
        new OA\Property(property: 'day_of_week', type: 'integer', minimum: 1, maximum: 7, example: 1),
        new OA\Property(property: 'start_time', type: 'string', example: '08:00'),
        new OA\Property(property: 'end_time', type: 'string', example: '20:00'),
        new OA\Property(property: 'effective_from', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'effective_until', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
    ],
)]
class CourtScheduleRuleSchema
{
}
