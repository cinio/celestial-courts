<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Response(
    response: 'Forbidden',
    description: 'Signed in, but not allowed (wrong role, or not the owner)',
    content: new OA\JsonContent(ref: '#/components/schemas/Message', example: ['message' => 'This action is unauthorized.']),
)]
class ForbiddenResponse
{
}
