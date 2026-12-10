<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/facilities/{facility}/cancellation-policies',
    summary: 'List cancellation policies',
    tags: ['Cancellation policies'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Policies, default first',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/CancellationPolicy')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/facilities/{facility}/cancellation-policies',
    summary: 'Create (owner, or staff with manage-pricing)',
    description: 'The first policy of a facility becomes its default.',
    tags: ['Cancellation policies'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name', 'rules'], properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Standard'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'is_default', type: 'boolean', description: 'Making a policy the default unsets the previous one.'),
        new OA\Property(property: 'is_active', type: 'boolean'),
        new OA\Property(property: 'rules', type: 'array', minItems: 1, maxItems: 10, items: new OA\Items(ref: '#/components/schemas/CancellationPolicyRule')),
    ])),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Created',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/CancellationPolicy'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}/cancellation-policies/{cancellation_policy}',
    summary: 'Get one',
    tags: ['Cancellation policies'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/CancellationPolicyId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Found',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/CancellationPolicy'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/facilities/{facility}/cancellation-policies/{cancellation_policy}',
    summary: 'Update (owner, or staff with manage-pricing)',
    description: 'Partial update.',
    tags: ['Cancellation policies'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/CancellationPolicyId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'is_default', type: 'boolean', description: 'Cannot be set to false; make another policy the default instead.'),
        new OA\Property(property: 'is_active', type: 'boolean', description: 'The default policy must stay active.'),
        new OA\Property(property: 'rules', type: 'array', minItems: 1, maxItems: 10, items: new OA\Items(ref: '#/components/schemas/CancellationPolicyRule'), description: 'When sent, replaces all rules.'),
    ])),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/CancellationPolicy'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/facilities/{facility}/cancellation-policies/{cancellation_policy}',
    summary: 'Delete (owner, or staff with manage-pricing)',
    description: 'Deleting the default makes the newest active policy the default.',
    tags: ['Cancellation policies'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/CancellationPolicyId')],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
class CancellationPolicies
{
}
