<?php

namespace App\OpenApi\Paths\Auth;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/auth/logout',
    summary: 'Logout user',
    description: 'Revokes the current Sanctum access token.',
    tags: ['Authentication'],
    security: [
        ['sanctum' => []],
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Logout successful',
        ),
        new OA\Response(
            response: 401,
            description: 'Unauthenticated',
        ),
    ],
)]
class Logout
{
}
