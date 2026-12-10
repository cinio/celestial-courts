<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Response(
    response: 'ValidationError',
    description: 'Validation failed',
    content: new OA\JsonContent(ref: '#/components/schemas/ValidationError'),
)]
class ValidationErrorResponse
{
}
