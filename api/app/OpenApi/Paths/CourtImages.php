<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/courts/{court}/image',
    summary: 'Set or replace a court\'s photo (owner or staff with manage-courts)',
    description: 'A court has one photo. Uploading replaces the old one, whose file is deleted. Returns the court with its new image_url.',
    tags: ['Courts'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId')],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['image'],
                properties: [
                    new OA\Property(property: 'image', type: 'string', format: 'binary', description: 'JPEG, PNG or WebP, up to 5 MB.'),
                ],
            ),
        ),
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Saved',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Court'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/courts/{court}/image',
    summary: 'Remove a court\'s photo (owner or staff with manage-courts)',
    description: 'Deletes the file. Succeeds even if the court has no photo.',
    tags: ['Courts'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/CourtId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Removed',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/Court'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
class CourtImages
{
}
