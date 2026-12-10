<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AvailabilitySlot',
    description: 'One bookable step (slot_minutes, default 60). Times are facility-local, "YYYY-MM-DD HH:MM". Unavailable when past, blocked, booked, unpriced, or the court/facility is inactive.',
    properties: [
        new OA\Property(property: 'start_at', type: 'string', example: '2030-06-10 18:00'),
        new OA\Property(property: 'end_at', type: 'string', example: '2030-06-10 19:00'),
        new OA\Property(property: 'available', type: 'boolean', example: true),
        new OA\Property(property: 'price', type: 'string', nullable: true, example: '450.00'),
    ],
)]
class AvailabilitySlotSchema
{
}
