<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/sports',
    summary: 'List sports',
    tags: ['Sports'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'All sports, by name',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Sport')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
    ],
)]
#[OA\Post(
    path: '/sports',
    summary: 'Create a sport (admin)',
    tags: ['Sports'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Tennis', description: 'Unique.'),
                new OA\Property(property: 'description', type: 'string', nullable: true),
                new OA\Property(property: 'is_active', type: 'boolean', example: true),
            ],
        ),
    ),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Created',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Sport'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/sports/{sport}',
    summary: 'Get a sport',
    tags: ['Sports'],
    parameters: [new OA\Parameter(name: 'sport', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [
        new OA\Response(
            response: 200,
            description: 'The sport',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Sport'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/sports/{sport}',
    summary: 'Update a sport (admin)',
    tags: ['Sports'],
    parameters: [new OA\Parameter(name: 'sport', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255),
                new OA\Property(property: 'description', type: 'string', nullable: true),
                new OA\Property(property: 'is_active', type: 'boolean'),
            ],
        ),
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Sport'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/sports/{sport}',
    summary: 'Delete a sport (admin)',
    tags: ['Sports'],
    parameters: [new OA\Parameter(name: 'sport', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
class Sports
{
}
