<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Juan Dela Cruz'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'juan@example.com'),
        new OA\Property(property: 'phone', type: 'string', nullable: true, example: '09171234567'),
        new OA\Property(
            property: 'roles',
            type: 'array',
            items: new OA\Items(type: 'string', enum: ['admin', 'facility-owner', 'facility-staff', 'customer']),
            example: ['customer'],
        ),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
)]
class UserSchema
{
}
