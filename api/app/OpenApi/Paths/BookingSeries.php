<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/booking-series',
    summary: 'My weekly bookings',
    tags: ['Weekly bookings'],
    responses: [
        new OA\Response(response: 200, description: 'Newest first', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/BookingSeries')),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
    ],
)]
#[OA\Post(
    path: '/booking-series/preview',
    summary: 'Which weeks are free, and their prices',
    description: 'The first week as for a single booking (court_id, start_at, end_at), and the number of weeks (2 to series_max_weeks, 8 by default).',
    tags: ['Weekly bookings'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/BookingSeriesInput')),
    responses: [
        new OA\Response(response: 200, description: 'Preview', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', properties: [
                new OA\Property(property: 'weeks', type: 'array', items: new OA\Items(properties: [
                    new OA\Property(property: 'start_at', type: 'string', example: '2030-06-10 17:00'),
                    new OA\Property(property: 'end_at', type: 'string', example: '2030-06-10 20:00'),
                    new OA\Property(property: 'available', type: 'boolean'),
                    new OA\Property(property: 'price', type: 'number'),
                    new OA\Property(property: 'reason', type: 'string', nullable: true, example: 'Already taken'),
                ])),
                new OA\Property(property: 'available', type: 'integer'),
                new OA\Property(property: 'total', type: 'number', description: 'Of the free weeks, paid all at once online.'),
            ], type: 'object'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Post(
    path: '/booking-series',
    summary: 'Book the same court and time every week',
    description: 'Each week becomes a pending booking, held for hold_minutes while the customer pays for all of them at once (POST /booking-series/{series}/pay); paying confirms them. Each week can be cancelled on its own under the facility rules, refunding that week. Taken weeks are a 422 under errors.weeks unless skip_unavailable is true. A customer can have max_active_series (3) running at once.',
    tags: ['Weekly bookings'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/BookingSeriesInput'),
        new OA\Schema(properties: [
            new OA\Property(property: 'skip_unavailable', type: 'boolean', default: false),
            new OA\Property(property: 'notes', type: 'string', nullable: true),
        ]),
    ])),
    responses: [
        new OA\Response(response: 201, description: 'Booked', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', properties: [
                new OA\Property(property: 'series', ref: '#/components/schemas/BookingSeries'),
                new OA\Property(property: 'skipped', type: 'array', items: new OA\Items(type: 'string')),
            ], type: 'object'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/booking-series/{series}',
    summary: 'One weekly booking with its weeks',
    description: 'Its customer, or staff of the facility who can see bookings.',
    tags: ['Weekly bookings'],
    parameters: [new OA\Parameter(name: 'series', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [
        new OA\Response(response: 200, description: 'Found', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', ref: '#/components/schemas/BookingSeries'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/booking-series/{series}/cancel',
    summary: 'Cancel every week that has not started',
    description: 'The customer gets each week its own refund under the cancellation rules; staff with manage-bookings cancel in full. Weeks already played are kept.',
    tags: ['Weekly bookings'],
    parameters: [new OA\Parameter(name: 'series', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(properties: [
        new OA\Property(property: 'reason', type: 'string', nullable: true),
    ])),
    responses: [
        new OA\Response(response: 200, description: 'Cancelled', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', ref: '#/components/schemas/BookingSeries'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
    ],
)]
#[OA\Schema(
    schema: 'BookingSeriesInput',
    required: ['court_id', 'start_at', 'end_at', 'weeks'],
    properties: [
        new OA\Property(property: 'court_id', type: 'integer'),
        new OA\Property(property: 'start_at', type: 'string', example: '2030-06-10 17:00', description: 'First week, facility-local.'),
        new OA\Property(property: 'end_at', type: 'string', example: '2030-06-10 20:00'),
        new OA\Property(property: 'weeks', type: 'integer', minimum: 2, maximum: 8),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'BookingSeries',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'status', type: 'string', enum: ['active', 'cancelled']),
        new OA\Property(property: 'facility', properties: [new OA\Property(property: 'id', type: 'integer'), new OA\Property(property: 'name', type: 'string')], type: 'object'),
        new OA\Property(property: 'court', properties: [new OA\Property(property: 'id', type: 'integer'), new OA\Property(property: 'name', type: 'string')], type: 'object'),
        new OA\Property(property: 'day_of_week', type: 'integer', description: '1 = Monday'),
        new OA\Property(property: 'start_time', type: 'string', example: '17:00'),
        new OA\Property(property: 'end_time', type: 'string', example: '20:00'),
        new OA\Property(property: 'starts_on', type: 'string', format: 'date'),
        new OA\Property(property: 'weeks', type: 'integer'),
        new OA\Property(property: 'booked_weeks', type: 'integer'),
        new OA\Property(property: 'upcoming_weeks', type: 'integer'),
        new OA\Property(property: 'next_start_at', type: 'string', nullable: true),
        new OA\Property(property: 'per_week_total', type: 'string', nullable: true, example: '900.00'),
        new OA\Property(property: 'awaiting_payment', type: 'boolean', description: 'Weeks are held until every week is paid for, upfront'),
        new OA\Property(property: 'pay_by', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'total_amount', type: 'string', example: '3600.00', description: 'All the booked weeks'),
        new OA\Property(property: 'payment', ref: '#/components/schemas/Payment', nullable: true),
        new OA\Property(property: 'notes', type: 'string', nullable: true),
        new OA\Property(property: 'cancelled_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'bookings', type: 'array', items: new OA\Items(ref: '#/components/schemas/Booking')),
    ],
    type: 'object',
)]
class BookingSeries
{
}
