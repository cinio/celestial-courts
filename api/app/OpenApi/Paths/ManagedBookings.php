<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/managed-bookings',
    summary: "Customers' bookings at all the facilities the user runs (owners and staff)",
    description: "The Bookings tab of owners and staff: facilities they own, or work at with manage-bookings or check-in (admins see every facility). upcoming: not over yet, soonest first (live holds included); past: played or no-show, newest first; cancelled: newest first. An owner's own bookings as a player are GET /bookings.",
    tags: ['Bookings'],
    parameters: [
        new OA\Parameter(name: 'scope', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['upcoming', 'past', 'cancelled'])),
        new OA\Parameter(name: 'facility_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'search', in: 'query', required: false, description: 'Customer name, email, phone, guest name or booking number.', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1)),
        new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 20, maximum: 50)),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Bookings', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Booking')),
            new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
    ],
)]
class ManagedBookings
{
}
