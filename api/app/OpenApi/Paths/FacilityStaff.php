<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/staff-permissions',
    summary: 'List the permissions an owner can grant',
    tags: ['Facility staff'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'The catalogue',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(properties: [
                    new OA\Property(property: 'slug', ref: '#/components/schemas/StaffPermissionSlug'),
                    new OA\Property(property: 'name', type: 'string', example: 'Manage courts'),
                    new OA\Property(property: 'description', type: 'string'),
                ])),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}/staff',
    summary: 'List facility staff',
    description: 'Only the facility owner and admins can see the staff list.',
    tags: ['Facility staff'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Staff, oldest first',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/FacilityStaff')),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Post(
    path: '/facilities/{facility}/staff',
    summary: 'Create (owner)',
    description: 'Adds an existing account as staff and gives them the facility-staff role. 422 if no account uses the email, it is the owner, or they are already on the staff. A previously removed person is restored.',
    tags: ['Facility staff'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['email'], properties: [
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ana@example.com', description: 'Email of an existing account.'),
        new OA\Property(property: 'position', type: 'string', maxLength: 255, nullable: true, example: 'Front desk'),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(ref: '#/components/schemas/StaffPermissionSlug')),
    ])),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Created',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/FacilityStaff'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/facilities/{facility}/staff/{staff}',
    summary: 'Get one',
    description: 'Only the facility owner and admins can see the staff list.',
    tags: ['Facility staff'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/StaffId')],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Found',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/FacilityStaff'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/facilities/{facility}/staff/{staff}',
    summary: 'Update (owner)',
    description: 'Partial update.',
    tags: ['Facility staff'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/StaffId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
        new OA\Property(property: 'position', type: 'string', maxLength: 255, nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean'),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(ref: '#/components/schemas/StaffPermissionSlug'), description: 'When sent, replaces all permissions.'),
    ])),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/FacilityStaff'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Delete(
    path: '/facilities/{facility}/staff/{staff}',
    summary: 'Delete (owner)',
    description: 'The facility-staff role is removed once they are not staff anywhere.',
    tags: ['Facility staff'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/StaffId')],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
class FacilityStaff
{
}
