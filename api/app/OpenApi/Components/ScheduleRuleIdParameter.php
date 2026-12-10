<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'ScheduleRuleId',
    name: 'schedule_rule',
    in: 'path',
    required: true,
    description: 'Must belong to the court in the path, or the response is 404.',
    schema: new OA\Schema(type: 'integer'),
)]
class ScheduleRuleIdParameter
{
}
