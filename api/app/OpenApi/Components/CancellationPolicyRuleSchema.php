<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CancellationPolicyRule',
    description: 'Cancel at least hours_before_booking hours before the start to get refund_percentage back. The rule with the largest threshold still met applies; none met = no refund.',
    required: ['hours_before_booking', 'refund_percentage'],
    properties: [
        new OA\Property(property: 'hours_before_booking', type: 'integer', minimum: 0, maximum: 8760, example: 24),
        new OA\Property(property: 'refund_percentage', type: 'number', minimum: 0, maximum: 100, example: 100),
    ],
)]
class CancellationPolicyRuleSchema
{
}
