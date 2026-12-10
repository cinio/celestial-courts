<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/amenities',
    summary: 'List amenities',
    tags: ['Amenities'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'The catalogue, by name',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Amenity')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
    ],
)]
#[OA\Post(
    path: '/amenities',
    summary: 'Create an amenity (admin)',
    tags: ['Amenities'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name'], properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Water Station', description: 'Unique.'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'icon', type: 'string', maxLength: 100, nullable: true, example: 'water'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
    ])),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Created',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Amenity'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/amenities/{amenity}',
    summary: 'Get an amenity',
    tags: ['Amenities'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/AmenityId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Found',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Amenity'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/amenities/{amenity}',
    summary: 'Update an amenity (admin)',
    tags: ['Amenities'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/AmenityId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name'], properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Water Station', description: 'Unique.'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'icon', type: 'string', maxLength: 100, nullable: true, example: 'water'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
    ])),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Amenity'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/amenities/{amenity}',
    summary: 'Delete an amenity (admin)',
    description: 'Also removes it from every facility.',
    tags: ['Amenities'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/AmenityId')],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}/amenities',
    summary: 'List a facility\'s amenities',
    tags: ['Amenities'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Amenities, by name',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Amenity')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/facilities/{facility}/amenities',
    summary: 'Set a facility\'s amenities (owner)',
    description: 'Replaces the whole list. Only the owner can do this, not staff.',
    tags: ['Amenities'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['amenity_ids'], properties: [
        new OA\Property(property: 'amenity_ids', type: 'array', items: new OA\Items(type: 'integer'), example: [1, 2], description: 'Active catalogue amenities. Send [] to clear.'),
    ])),
    responses: [
        new OA\Response(
            response: 200,
            description: 'The facility\'s amenities after saving',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Amenity')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
class Amenities
{
}
