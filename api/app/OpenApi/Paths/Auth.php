<?php

namespace App\OpenApi\Paths;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/auth/register',
    summary: 'Register a customer',
    description: 'Creates a customer account and returns a token.',
    tags: ['Authentication'],
    security: [],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'email', 'password', 'password_confirmation'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Juan Dela Cruz'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'juan@example.com'),
                new OA\Property(property: 'phone', type: 'string', maxLength: 20, nullable: true, example: '09171234567'),
                new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, example: 'password123'),
                new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'password123'),
            ],
        ),
    ),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Registered',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Registration successful.'),
                new OA\Property(property: 'data', ref: '#/components/schemas/AuthToken'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Post(
    path: '/auth/login',
    summary: 'Log in',
    description: 'Any role can log in here.',
    tags: ['Authentication'],
    security: [],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['password'],
            properties: [
                new OA\Property(property: 'login', type: 'string', description: 'Email or username (staff accounts created by an owner). Send this or email.', example: 'customer@celestialcourts.test'),
                new OA\Property(property: 'email', type: 'string', format: 'email', description: 'Older field, still accepted instead of login.'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password'),
            ],
            examples: [
                new OA\Examples(example: 'Admin', summary: 'Seeded admin', value: ['email' => 'admin@celestialcourts.test', 'password' => 'password']),
                new OA\Examples(example: 'Facility Owner', summary: 'Seeded facility owner', value: ['email' => 'owner@celestialcourts.test', 'password' => 'password']),
                new OA\Examples(example: 'Facility Staff', summary: 'Seeded facility staff', value: ['email' => 'staff@celestialcourts.test', 'password' => 'password']),
                new OA\Examples(example: 'Customer', summary: 'Seeded customer', value: ['email' => 'customer@celestialcourts.test', 'password' => 'password']),
            ],
        ),
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Logged in',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Login successful.'),
                new OA\Property(property: 'data', ref: '#/components/schemas/AuthToken'),
            ]),
        ),
        new OA\Response(response: 401, description: 'Invalid email, username or password', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(response: 403, description: 'Account deactivated', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Post(
    path: '/auth/facility-owner/login',
    summary: 'Log in to the owner app',
    description: 'Same as /auth/login, but only facility owners and facility staff are accepted.',
    tags: ['Authentication'],
    security: [],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['password'],
            properties: [
                new OA\Property(property: 'login', type: 'string', description: 'Email or username (staff accounts created by an owner). Send this or email.', example: 'owner@celestialcourts.test'),
                new OA\Property(property: 'email', type: 'string', format: 'email', description: 'Older field, still accepted instead of login.'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password'),
            ],
        ),
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Logged in',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Login successful.'),
                new OA\Property(property: 'data', ref: '#/components/schemas/AuthToken'),
            ]),
        ),
        new OA\Response(response: 401, description: 'Invalid email, username or password', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(response: 403, description: 'Account deactivated, or not an owner or staff member', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Get(
    path: '/auth/me',
    summary: 'Current user',
    tags: ['Authentication'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'The signed-in user',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'data', ref: '#/components/schemas/User'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
    ],
)]
#[OA\Put(
    path: '/auth/profile',
    summary: 'Update profile',
    tags: ['Authentication'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'email'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Juan Dela Cruz'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'juan@example.com'),
                new OA\Property(property: 'phone', type: 'string', maxLength: 20, nullable: true, example: '09171234567'),
            ],
        ),
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Updated user',
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Profile updated successfully.'),
                new OA\Property(property: 'data', ref: '#/components/schemas/User'),
            ]),
        ),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Put(
    path: '/auth/password',
    summary: 'Change password',
    description: 'Signs out every other device (their tokens are revoked). The current token keeps working.',
    tags: ['Authentication'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['current_password', 'password', 'password_confirmation'],
            properties: [
                new OA\Property(property: 'current_password', type: 'string', format: 'password'),
                new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8),
                new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
            ],
        ),
    ),
    responses: [
        new OA\Response(response: 200, description: 'Password changed', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
        new OA\Response(ref: '#/components/responses/ValidationError', response: 422),
    ],
)]
#[OA\Post(
    path: '/auth/logout',
    summary: 'Log out',
    description: 'Revokes the token used for this request.',
    tags: ['Authentication'],
    responses: [
        new OA\Response(response: 200, description: 'Logged out', content: new OA\JsonContent(ref: '#/components/schemas/Message')),
        new OA\Response(ref: '#/components/responses/Unauthenticated', response: 401),
    ],
)]
class Auth
{
}
