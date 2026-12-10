<?php

namespace App\OpenApi\Paths\Auth;

use OpenApi\Attributes as OA;

#[OA\PathItem(
    path: '/auth/login',
    post: new OA\Post(
        summary: 'Login',
        description: 'Authenticates a user and returns a Sanctum access token. Supported roles: admin, facility-owner, facility-staff, and customer.',
        tags: ['Authentication'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(
                        property: 'email',
                        type: 'string',
                        format: 'email',
                        example: 'customer@celestialcourts.test',
                    ),
                    new OA\Property(
                        property: 'password',
                        type: 'string',
                        format: 'password',
                        example: 'password',
                    ),
                ],
                examples: [
                    new OA\Examples(
                        example: 'Admin',
                        summary: 'System Administrator',
                        value: [
                            'email' => 'admin@celestialcourts.test',
                            'password' => 'password',
                        ],
                    ),
                    new OA\Examples(
                        example: 'Facility Owner',
                        summary: 'Facility Owner',
                        value: [
                            'email' => 'owner@celestialcourts.test',
                            'password' => 'password',
                        ],
                    ),
                    new OA\Examples(
                        example: 'Facility Staff',
                        summary: 'Facility Staff',
                        value: [
                            'email' => 'staff@celestialcourts.test',
                            'password' => 'password',
                        ],
                    ),
                    new OA\Examples(
                        example: 'Customer',
                        summary: 'Test Customer',
                        value: [
                            'email' => 'customer@celestialcourts.test',
                            'password' => 'password',
                        ],
                    ),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Login successful',
            ),
            new OA\Response(
                response: 401,
                description: 'Invalid email or password',
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
            ),
        ],
    ),
)]
class Login
{
}
