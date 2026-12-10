<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'BookingId',
    name: 'booking',
    in: 'path',
    required: true,
    schema: new OA\Schema(type: 'integer'),
)]
class BookingIdParameter
{
}
