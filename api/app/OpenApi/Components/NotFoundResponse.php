<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Response(
    response: 'NotFound',
    description: 'Resource not found',
    content: new OA\JsonContent(ref: '#/components/schemas/Message', example: ['message' => 'Resource not found.']),
)]
class NotFoundResponse
{
}
