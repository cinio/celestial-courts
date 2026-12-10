<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'OperatingHour',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'day_of_week', type: 'integer', minimum: 1, maximum: 7, example: 1, description: '1 = Monday ... 7 = Sunday'),
        new OA\Property(property: 'open_time', type: 'string', nullable: true, example: '08:00'),
        new OA\Property(property: 'close_time', type: 'string', nullable: true, example: '22:00'),
        new OA\Property(property: 'is_closed', type: 'boolean', example: false),
    ],
)]
class OperatingHourSchema
{
}
