<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/facilities/{facility}/images',
    summary: 'List a facility\'s images',
    tags: ['Facility images'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Images, by sort_order',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/FacilityImage')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/facilities/{facility}/images',
    summary: 'Upload an image (owner)',
    description: 'Added at the end. The first image of a facility becomes its primary image.',
    tags: ['Facility images'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['image'],
                properties: [
                    new OA\Property(property: 'image', type: 'string', format: 'binary', description: 'JPEG, PNG or WebP, up to 5 MB.'),
                    new OA\Property(property: 'alt_text', type: 'string', maxLength: 255, nullable: true),
                ],
            ),
        ),
    ),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Uploaded',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/FacilityImage'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}/images/{image}',
    summary: 'Get an image',
    tags: ['Facility images'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(ref: '#/components/parameters/ImageId'),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'The image',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/FacilityImage'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/facilities/{facility}/images/{image}',
    summary: 'Update an image (owner)',
    description: 'Setting is_primary to true makes every other image of the facility non-primary.',
    tags: ['Facility images'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(ref: '#/components/parameters/ImageId'),
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(properties: [
            new OA\Property(property: 'is_primary', type: 'boolean', example: true),
            new OA\Property(property: 'alt_text', type: 'string', maxLength: 255, nullable: true),
        ]),
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/FacilityImage'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/facilities/{facility}/images/{image}',
    summary: 'Delete an image (owner)',
    description: 'Deletes the file too. Later images move up one place; if it was primary, the new first image becomes primary.',
    tags: ['Facility images'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(ref: '#/components/parameters/ImageId'),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/facilities/{facility}/images/{image}/sort',
    summary: 'Move an image (owner)',
    description: 'Moves the image to sort_order (1-based) and shifts the others. Positions past the end go last.',
    tags: ['Facility images'],
    parameters: [
        new OA\Parameter(ref: '#/components/parameters/FacilityId'),
        new OA\Parameter(ref: '#/components/parameters/ImageId'),
    ],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['sort_order'],
            properties: [new OA\Property(property: 'sort_order', type: 'integer', minimum: 1, example: 1)],
        ),
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'All of the facility\'s images in their new order',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/FacilityImage')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
class FacilityImages
{
}
