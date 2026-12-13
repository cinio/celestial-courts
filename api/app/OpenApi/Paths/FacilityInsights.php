<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/facilities/{facility}/reports',
    summary: 'Owner report: bookings, revenue and use',
    description: 'Facility owner and admins only. from/to are inclusive facility-local days, a year at most; default the last 30 days. bookings counts confirmed, checked-in, completed and no-show bookings; revenue counts confirmed, checked-in and completed.',
    tags: ['Facility reports'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(name: 'from', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        new OA\Parameter(name: 'to', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Report', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', properties: [
                new OA\Property(property: 'from', type: 'string', format: 'date'),
                new OA\Property(property: 'to', type: 'string', format: 'date'),
                new OA\Property(property: 'currency', type: 'string', example: 'PHP'),
                new OA\Property(property: 'summary', type: 'object', description: 'bookings, revenue, hours_booked, average_booking, utilization (%), cancelled, cancellation_rate, no_shows, no_show_rate, walk_ins, booked_by_staff, booked_online'),
                new OA\Property(property: 'by_day', type: 'array', items: new OA\Items(properties: [
                    new OA\Property(property: 'date', type: 'string', format: 'date'),
                    new OA\Property(property: 'bookings', type: 'integer'),
                    new OA\Property(property: 'revenue', type: 'number'),
                ])),
                new OA\Property(property: 'by_court', type: 'array', items: new OA\Items(properties: [
                    new OA\Property(property: 'court_id', type: 'integer'),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'bookings', type: 'integer'),
                    new OA\Property(property: 'hours_booked', type: 'number'),
                    new OA\Property(property: 'revenue', type: 'number'),
                    new OA\Property(property: 'utilization', type: 'number'),
                ])),
                new OA\Property(property: 'by_hour', type: 'array', items: new OA\Items(properties: [
                    new OA\Property(property: 'hour', type: 'integer'),
                    new OA\Property(property: 'bookings', type: 'integer'),
                ])),
                new OA\Property(property: 'by_weekday', type: 'array', items: new OA\Items(properties: [
                    new OA\Property(property: 'day_of_week', type: 'integer'),
                    new OA\Property(property: 'bookings', type: 'integer'),
                ])),
                new OA\Property(property: 'top_customers', type: 'array', items: new OA\Items(properties: [
                    new OA\Property(property: 'user_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'walk_in', type: 'boolean'),
                    new OA\Property(property: 'bookings', type: 'integer'),
                    new OA\Property(property: 'revenue', type: 'number'),
                    new OA\Property(property: 'no_shows', type: 'integer'),
                    new OA\Property(property: 'cancelled', type: 'integer'),
                ])),
            ], type: 'object'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}/activity',
    summary: 'Staff activity log (owner)',
    description: 'What the owner and staff did at this facility: bookings made, confirmed, cancelled, checked in and marked no-show; blocks; courts, pricing and hours; staff changes. Customer actions are not logged. Newest first.',
    tags: ['Facility reports'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(name: 'user_id', in: 'query', required: false, description: 'Only this person.', schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'area', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['booking', 'block', 'court', 'pricing', 'hours', 'facility', 'staff'])),
        new OA\Parameter(name: 'from', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        new OA\Parameter(name: 'to', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1)),
        new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 30, maximum: 100)),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Entries', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', type: 'array', items: new OA\Items(properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'action', type: 'string', example: 'booking.cancelled'),
                new OA\Property(property: 'description', type: 'string', example: 'Cancelled CC-301210-7KQ2ZD: Court 1, Mon Jun 10, 10:00–11:00 AM'),
                new OA\Property(property: 'user', properties: [new OA\Property(property: 'id', type: 'integer'), new OA\Property(property: 'name', type: 'string')], type: 'object', nullable: true),
                new OA\Property(property: 'subject_type', type: 'string', nullable: true, example: 'Booking'),
                new OA\Property(property: 'subject_id', type: 'integer', nullable: true),
                new OA\Property(property: 'properties', type: 'object'),
                new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
            ])),
            new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}/customers',
    summary: 'Customers who booked here',
    description: 'Staff who can see bookings. One row per customer account, and one per walk-in guest name. Most recent booking first. Open one with GET /facilities/{facility}/bookings?customer_id= or ?guest_name=.',
    tags: ['Facility reports'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(name: 'search', in: 'query', required: false, description: 'Name, email, phone or booking number.', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1)),
        new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 30, maximum: 100)),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Customers', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', type: 'array', items: new OA\Items(properties: [
                new OA\Property(property: 'user_id', type: 'integer', nullable: true),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'email', type: 'string', nullable: true),
                new OA\Property(property: 'phone', type: 'string', nullable: true),
                new OA\Property(property: 'walk_in', type: 'boolean'),
                new OA\Property(property: 'bookings', type: 'integer'),
                new OA\Property(property: 'upcoming', type: 'integer'),
                new OA\Property(property: 'no_shows', type: 'integer'),
                new OA\Property(property: 'cancelled', type: 'integer'),
                new OA\Property(property: 'total_spent', type: 'number'),
                new OA\Property(property: 'last_booking_at', type: 'string', nullable: true, example: '2030-06-10 10:00'),
            ])),
            new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
    ],
)]
class FacilityInsights
{
}
