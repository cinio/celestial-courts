<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'BookingInput',
    description: 'Whole, contiguous, available slots from the court\'s availability. Facility-local "YYYY-MM-DD HH:MM", same day (or ending at the next midnight), at most max_slots (6) hours, within advance_days (60).',
    required: ['court_id', 'start_at', 'end_at'],
    properties: [
        new OA\Property(property: 'court_id', type: 'integer', example: 1),
        new OA\Property(property: 'start_at', type: 'string', example: '2030-06-10 18:00'),
        new OA\Property(property: 'end_at', type: 'string', example: '2030-06-10 20:00'),
        new OA\Property(property: 'notes', type: 'string', nullable: true, maxLength: 500),
    ],
)]
class BookingInputSchema
{
}
