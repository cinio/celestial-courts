<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Response(
    response: 'Conflict',
    description: 'Another booking took the slot at the same moment',
    content: new OA\JsonContent(ref: '#/components/schemas/Message', example: ['message' => 'Someone just booked that time. Please pick another slot.']),
)]
class ConflictResponse
{
}
