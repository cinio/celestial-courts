<?php

namespace App\OpenApi\Paths\Auth;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/auth/me',
    summary: 'Get authenticated user',
    description: 'Returns the currently authenticated user.',
    tags: ['Authentication'],
    security: [
        ['sanctum' => []],
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Authenticated user',
        ),
        new OA\Response(
            response: 401,
            description: 'Unauthenticated',
        ),
    ],
)]
class Me
{
}
