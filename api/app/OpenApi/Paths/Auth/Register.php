<?php

namespace App\OpenApi\Paths\Auth;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/auth/register',
    summary: 'Register a new user',
    description: 'Creates a new customer account.',
    tags: ['Authentication'],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'email', 'password', 'password_confirmation'],
            properties: [
                new OA\Property(
                    property: 'name',
                    type: 'string',
                    example: 'John Doe',
                ),
                new OA\Property(
                    property: 'email',
                    type: 'string',
                    format: 'email',
                    example: 'john@example.com',
                ),
                new OA\Property(
                    property: 'phone',
                    type: 'string',
                    nullable: true,
                    example: '09171234567',
                ),
                new OA\Property(
                    property: 'password',
                    type: 'string',
                    format: 'password',
                    example: 'password123',
                ),
                new OA\Property(
                    property: 'password_confirmation',
                    type: 'string',
                    format: 'password',
                    example: 'password123',
                ),
            ],
        ),
    ),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Registration successful',
        ),
        new OA\Response(
            response: 422,
            description: 'Validation error',
        ),
    ],
)]
class Register
{
}
