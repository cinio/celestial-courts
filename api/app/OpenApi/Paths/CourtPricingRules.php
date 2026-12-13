<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/courts/{court}/pricing-rules',
    summary: 'List court pricing rules',
    tags: ['Court pricing rules'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Rules: every-day rules first, then by day and start time',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/CourtPricingRule')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/courts/{court}/pricing-rules',
    summary: 'Create (owner, or staff with manage-pricing)',
    description: 'Four kinds of rule: day + time, day only, time only, or neither (base price). A booking uses the most specific active rule that matches. Rules of the same kind may not overlap (same day, overlapping times and effective dates); that is a 422.',
    tags: ['Court pricing rules'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CourtPricingRuleInput')),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Created',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/CourtPricingRule'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/courts/{court}/pricing-rules/{pricing_rule}',
    summary: 'Get one',
    tags: ['Court pricing rules'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId'), new OA\Parameter(ref: '#/components/parameters/PricingRuleId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Found',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/CourtPricingRule'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/courts/{court}/pricing-rules/{pricing_rule}',
    summary: 'Update (owner, or staff with manage-pricing)',
    description: 'Four kinds of rule: day + time, day only, time only, or neither (base price). A booking uses the most specific active rule that matches. Rules of the same kind may not overlap (same day, overlapping times and effective dates); that is a 422. Partial: send only what changes (e.g. just is_active to turn a rule off, or just price); fields not sent keep their values, and send null to clear day_of_week or the times.',
    tags: ['Court pricing rules'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId'), new OA\Parameter(ref: '#/components/parameters/PricingRuleId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CourtPricingRuleInput')),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/CourtPricingRule'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/courts/{court}/pricing-rules/{pricing_rule}',
    summary: 'Delete (owner, or staff with manage-pricing)',
    tags: ['Court pricing rules'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId'), new OA\Parameter(ref: '#/components/parameters/PricingRuleId')],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
class CourtPricingRules
{
}
