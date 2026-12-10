<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'StaffPermissionSlug',
    type: 'string',
    enum: ['manage-courts', 'manage-schedules', 'manage-pricing'],
    description: 'manage-courts: courts. manage-schedules: operating hours, schedule rules, court blocks. manage-pricing: pricing rules, cancellation policies.',
)]
class StaffPermissionSlugSchema
{
}
