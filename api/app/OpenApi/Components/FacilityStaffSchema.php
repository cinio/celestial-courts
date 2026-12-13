<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'FacilityStaff',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'facility_id', type: 'integer', example: 1),
        new OA\Property(property: 'user', properties: [
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'email', type: 'string', nullable: true),
            new OA\Property(property: 'username', type: 'string', nullable: true, example: 'juan.frontdesk'),
            new OA\Property(property: 'phone', type: 'string', nullable: true),
        ], type: 'object'),
        new OA\Property(property: 'account_managed', type: 'boolean', description: 'True when the owner created this account (username login): the owner can edit its details and reset its password.'),
        new OA\Property(property: 'position', type: 'string', nullable: true, example: 'Front desk'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true, description: 'Inactive staff keep their permissions on record but cannot use them.'),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(ref: '#/components/schemas/StaffPermissionSlug')),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
)]
class FacilityStaffSchema
{
}
