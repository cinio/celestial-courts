<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Payment',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'paid', 'partially_refunded', 'refunded', 'expired', 'failed']),
        new OA\Property(property: 'status_label', type: 'string', example: 'Waiting for payment'),
        new OA\Property(property: 'amount', type: 'string', example: '600.00'),
        new OA\Property(property: 'refunded_amount', type: 'string', example: '0.00'),
        new OA\Property(property: 'currency', type: 'string', example: 'PHP'),
        new OA\Property(property: 'method', type: 'string', nullable: true, example: 'gcash'),
        new OA\Property(property: 'at_the_desk', type: 'boolean'),
        new OA\Property(property: 'booking_id', type: 'integer', nullable: true),
        new OA\Property(property: 'series_id', type: 'integer', nullable: true),
        new OA\Property(property: 'checkout_url', type: 'string', description: 'Only while pending, for the customer: open it to pay'),
        new OA\Property(property: 'refunds', type: 'array', items: new OA\Items(properties: [
            new OA\Property(property: 'amount', type: 'string'),
            new OA\Property(property: 'status', type: 'string', enum: ['processing', 'succeeded', 'failed']),
            new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        ])),
        new OA\Property(property: 'paid_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
#[OA\Post(
    path: '/bookings/{booking}/pay',
    summary: 'Pay for a booking online (its customer)',
    description: 'Opens (or reopens) the gateway checkout for a pending booking: open data.checkout_url in a browser. GCash, Maya, QR Ph and cards through PayMongo (PAYMENT_GATEWAY=fake serves a test page instead). Afterwards the browser goes to return_url with ?payment=<id>&result=paid|cancelled; then call POST /payments/{payment}/refresh. Paying confirms the booking. 422 when its time to pay ran out, or for one week of a weekly booking.',
    tags: ['Payments'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/BookingId')],
    requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(properties: [
        new OA\Property(property: 'return_url', type: 'string', example: 'celestialcourts://payment-return', description: 'The app’s schemes (celestialcourts, exp, exps) or http(s) on PAYMENT_RETURN_HOSTS'),
    ])),
    responses: [
        new OA\Response(response: 201, description: 'Checkout open', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', ref: '#/components/schemas/Payment'),
        ])),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Post(
    path: '/booking-series/{series}/pay',
    summary: 'Pay for every week of a weekly booking at once (its customer)',
    description: 'Like POST /bookings/{booking}/pay, for all the weeks still waiting for payment.',
    tags: ['Payments'],
    parameters: [new OA\Parameter(name: 'series', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(properties: [
        new OA\Property(property: 'return_url', type: 'string'),
    ])),
    responses: [
        new OA\Response(response: 201, description: 'Checkout open', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', ref: '#/components/schemas/Payment'),
        ])),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/payments/{payment}',
    summary: 'A payment, with its refunds (its customer)',
    tags: ['Payments'],
    parameters: [new OA\Parameter(name: 'payment', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [
        new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', ref: '#/components/schemas/Payment'),
        ])),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/payments/{payment}/refresh',
    summary: 'Check a payment after the checkout (its customer)',
    description: 'Asks the gateway whether the checkout was paid, in case its webhook has not arrived yet, and confirms the booking if so.',
    tags: ['Payments'],
    parameters: [new OA\Parameter(name: 'payment', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [
        new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'data', ref: '#/components/schemas/Payment'),
        ])),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/webhooks/paymongo',
    summary: 'PayMongo webhook (called by PayMongo)',
    description: 'No sign-in; verified with the Paymongo-Signature header and PAYMONGO_WEBHOOK_SECRET. Handles checkout_session.payment.paid and payment.refund.updated. Register it with: php artisan payments:paymongo-webhook https://<host>/api/webhooks/paymongo',
    tags: ['Payments'],
    security: [],
    responses: [
        new OA\Response(response: 200, description: 'Received'),
        new OA\Response(response: 401, description: 'Bad signature'),
    ],
)]
class Payments
{
}
