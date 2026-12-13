<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/bookings',
    summary: 'List your bookings',
    description: 'upcoming: pending (unexpired) and confirmed/checked-in not yet over, soonest first. past: completed, no-shows, and confirmed/checked-in already over, latest first. cancelled: cancelled and expired.',
    tags: ['Bookings'],
    parameters: [
        new OA\Parameter(name: 'scope', in: 'query', required: false, description: 'upcoming, past or cancelled; omit for all', schema: new OA\Schema(type: 'string', enum: ['upcoming', 'past', 'cancelled'])),
        new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1)),
        new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 20, maximum: 50)),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Your bookings',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Booking')),
                new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Post(
    path: '/bookings',
    summary: 'Hold slots (customer)',
    description: 'Creates a pending booking that holds the slots for hold_minutes (default 15): the time to pay. Pay with POST /bookings/{booking}/pay before hold_expires_at, or it expires and the slots free up. At most 3 unpaid bookings at a time. Prices and the cancellation rules are copied onto the booking.',
    tags: ['Bookings'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/BookingInput')),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Held',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Booking'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Conflict', response: 409),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/bookings/{booking}',
    summary: 'Get a booking (its customer, or facility staff who can see bookings)',
    tags: ['Bookings'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/BookingId'),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'The booking',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Booking'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/bookings/{booking}/confirm',
    summary: 'Paid at the desk: confirm a held booking (staff with manage-bookings)',
    description: 'For a customer who pays at the desk instead of online: records a cash payment and closes the booking’s online checkout. Customers confirm by paying online (POST /bookings/{booking}/pay). 422 when the hold has expired or the booking is not pending.',
    tags: ['Bookings'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/BookingId'),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Confirmed',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Booking'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Post(
    path: '/bookings/{booking}/cancel',
    summary: 'Cancel a booking (its customer, or owner/staff with manage-bookings)',
    description: 'Pending or confirmed only. A customer cancels before the start and gets the refund_percentage of the rule with the largest hours_before_booking still met (pending holds: 100). A facility cancellation refunds 100.',
    tags: ['Bookings'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/BookingId'),
    ],
    requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(properties: [new OA\Property(property: 'reason', type: 'string', nullable: true, maxLength: 500)])),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Cancelled',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Booking'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Post(
    path: '/bookings/{booking}/check-in',
    summary: 'Check a player in (owner, or staff with manage-bookings or check-in)',
    description: 'Confirmed bookings, from 30 minutes before the start until the end.',
    tags: ['Bookings'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/BookingId'),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Checked in',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Booking'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Post(
    path: '/bookings/{booking}/no-show',
    summary: 'Mark a no-show (owner, or staff with manage-bookings or check-in)',
    description: 'Confirmed bookings that have started. The slot stays taken.',
    tags: ['Bookings'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/BookingId'),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Marked as a no-show',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Booking'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}/bookings',
    summary: 'List a facility\'s bookings (owner, or staff with manage-bookings or check-in)',
    description: 'By start time. Without status, lapsed holds and expired bookings are left out.',
    tags: ['Bookings'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(name: 'date', in: 'query', required: false, description: 'YYYY-MM-DD (facility-local)', schema: new OA\Schema(type: 'string', format: 'date')),
        new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'no_show', 'expired'])),
        new OA\Parameter(name: 'court_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'customer_id', in: 'query', required: false, description: 'One customer account (from GET /facilities/{facility}/customers).', schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'guest_name', in: 'query', required: false, description: 'One walk-in guest, by exact name.', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'search', in: 'query', required: false, description: 'Customer name, email, phone, guest name or booking number.', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1)),
        new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 50, maximum: 100)),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'The bookings',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Booking')),
                new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Post(
    path: '/facilities/{facility}/bookings',
    summary: 'Book for a customer or walk-in guest (owner, or staff with manage-bookings)',
    description: 'Confirmed at once. Give customer_email for an existing account, or guest_name (and optionally guest_phone) for a walk-in.',
    tags: ['Bookings'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(allOf: [
            new OA\Schema(ref: '#/components/schemas/BookingInput'),
            new OA\Schema(properties: [
                new OA\Property(property: 'customer_email', type: 'string', format: 'email', description: 'An existing account; or send guest_name instead'),
                new OA\Property(property: 'guest_name', type: 'string', maxLength: 255),
                new OA\Property(property: 'guest_phone', type: 'string', nullable: true, maxLength: 20),
            ]),
        ]),
    ),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Booked',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Booking'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/Conflict', response: 409),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
class Bookings
{
}
