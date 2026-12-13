<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Booking',
    description: 'start_at/end_at are facility-local "YYYY-MM-DD HH:MM"; the *_at instants (hold_expires_at, confirmed_at, ...) are ISO 8601 UTC.',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'booking_number', type: 'string', example: 'CC-301210-7KQ2ZD'),
        new OA\Property(property: 'series_id', type: 'integer', nullable: true, description: 'Set when this booking is one week of a weekly booking.'),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'no_show', 'expired']),
        new OA\Property(property: 'facility', properties: [
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(property: 'name', type: 'string'),
        ], type: 'object'),
        new OA\Property(property: 'court', properties: [
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'sport', type: 'string', nullable: true, example: 'Badminton'),
        ], type: 'object'),
        new OA\Property(property: 'start_at', type: 'string', example: '2030-06-10 18:00'),
        new OA\Property(property: 'end_at', type: 'string', example: '2030-06-10 20:00'),
        new OA\Property(property: 'price_breakdown', type: 'array', items: new OA\Items(properties: [
            new OA\Property(property: 'start_at', type: 'string', example: '2030-06-10 18:00'),
            new OA\Property(property: 'end_at', type: 'string', example: '2030-06-10 19:00'),
            new OA\Property(property: 'price', type: 'string', example: '450.00'),
        ])),
        new OA\Property(property: 'subtotal', type: 'string', example: '900.00'),
        new OA\Property(property: 'discount', type: 'string', example: '0.00'),
        new OA\Property(property: 'total_amount', type: 'string', example: '900.00'),
        new OA\Property(property: 'currency', type: 'string', example: 'PHP'),
        new OA\Property(property: 'payment', type: 'object', nullable: true, description: 'Null until a payment is started.', properties: [
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(property: 'status', type: 'string', enum: ['pending', 'paid', 'partially_refunded', 'refunded', 'expired', 'failed']),
            new OA\Property(property: 'status_label', type: 'string', example: 'Paid'),
            new OA\Property(property: 'method', type: 'string', nullable: true, example: 'gcash', description: 'gcash, paymaya, qrph, card; cash when paid at the desk'),
            new OA\Property(property: 'at_the_desk', type: 'boolean'),
            new OA\Property(property: 'amount', type: 'string', example: '600.00'),
            new OA\Property(property: 'refunded_amount', type: 'string', example: '0.00'),
            new OA\Property(property: 'for_weekly_booking', type: 'boolean', description: 'Paid together with the other weeks'),
        ]),
        new OA\Property(property: 'hold_expires_at', type: 'string', format: 'date-time', nullable: true, description: 'Pending only: pay before this.'),
        new OA\Property(property: 'customer', description: 'The account, or the walk-in guest (id and email null).', properties: [
            new OA\Property(property: 'id', type: 'integer', nullable: true),
            new OA\Property(property: 'name', type: 'string', nullable: true),
            new OA\Property(property: 'email', type: 'string', nullable: true),
            new OA\Property(property: 'phone', type: 'string', nullable: true),
        ], type: 'object'),
        new OA\Property(property: 'booked_by_staff', type: 'boolean'),
        new OA\Property(property: 'cancellation_rules', description: 'Copied from the facility\'s default policy when booked; these decide the refund.', type: 'array', items: new OA\Items(properties: [
            new OA\Property(property: 'hours_before_booking', type: 'integer', example: 24),
            new OA\Property(property: 'refund_percentage', type: 'number', example: 100),
        ])),
        new OA\Property(property: 'confirmed_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'checked_in_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'cancelled_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'cancellation_reason', type: 'string', nullable: true),
        new OA\Property(property: 'refund_percentage', type: 'number', nullable: true, example: 50),
        new OA\Property(property: 'notes', type: 'string', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
)]
class BookingSchema
{
}
