<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Response(
    response: 'Unauthenticated',
    description: 'Missing or invalid token',
    content: new OA\JsonContent(ref: '#/components/schemas/Message', example: ['message' => 'Unauthenticated.']),
)]
class UnauthenticatedResponse
{
}
