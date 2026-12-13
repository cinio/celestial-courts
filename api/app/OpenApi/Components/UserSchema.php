<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Juan Dela Cruz'),
        new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true, example: 'juan@example.com', description: 'Null for staff accounts that sign in with a username.'),
        new OA\Property(property: 'username', type: 'string', nullable: true, description: 'Set on staff accounts an owner created; they sign in with it.'),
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
