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
    description: 'Two ways. Create a new account: send name, username and password (no email; the person signs in with the username, and the owner can later edit it and reset its password). Or link an existing account: send its email. Either way they get the facility-staff role. 422 if the username is taken, no account uses the email, it is the owner, or they are already on the staff. A previously removed person is restored.',
    tags: ['Facility staff'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Juan Dela Cruz', description: 'New account: required.'),
        new OA\Property(property: 'username', type: 'string', minLength: 3, maxLength: 30, pattern: '^[a-z0-9._-]+$', example: 'juan.frontdesk', description: 'New account: required, unique. Lowercase letters, numbers, dots, dashes, underscores.'),
        new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, description: 'New account: required. Give it to the staff member; they can change it in their profile.'),
        new OA\Property(property: 'phone', type: 'string', maxLength: 20, nullable: true),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ana@example.com', description: 'Existing account: its email. Not together with username.'),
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
    description: 'Partial update. name, username and phone change the account itself, so they are accepted only for accounts the owner created (account_managed); otherwise 422.',
    tags: ['Facility staff'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/StaffId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
        new OA\Property(property: 'position', type: 'string', maxLength: 255, nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean'),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(ref: '#/components/schemas/StaffPermissionSlug'), description: 'When sent, replaces all permissions.'),
        new OA\Property(property: 'name', type: 'string', maxLength: 255),
        new OA\Property(property: 'username', type: 'string', minLength: 3, maxLength: 30, pattern: '^[a-z0-9._-]+$'),
        new OA\Property(property: 'phone', type: 'string', maxLength: 20, nullable: true),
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
    description: 'The facility-staff role is removed once they are not staff anywhere. An account the owner created is then also deactivated, so its login stops working.',
    tags: ['Facility staff'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/StaffId')],
    responses: [
        new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
    ],
)]
#[OA\Put(
    path: '/facilities/{facility}/staff/{staff}/password',
    summary: 'Reset a staff password (owner)',
    description: 'Sets a new password on an account the owner created (account_managed) and signs it out everywhere. 403 for people who registered their own account: they manage their own password.',
    tags: ['Facility staff'],
    parameters: [new OA\Parameter(ref: '#/components/parameters/FacilityId'), new OA\Parameter(ref: '#/components/parameters/StaffId')],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['password', 'password_confirmation'], properties: [
        new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8),
        new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
    ])),
    responses: [
        new OA\Response(response: 200, description: 'Password reset', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/Forbidden', response: 403),
        new OA\Response(ref: '#/components/responses/NotFound', response: 404),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
class FacilityStaff
{
}
