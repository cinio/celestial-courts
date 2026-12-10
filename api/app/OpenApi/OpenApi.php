<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\OpenApi(
    info: new OA\Info(
        version: '1.0.0',
        title: 'Celestial Courts API',
        description: 'API for the Celestial Courts court booking platform.',
    ),
    servers: [
        new OA\Server(
            url: '/api',
            description: 'Celestial Courts API',
        ),
    ],
    security: [
        ['sanctum' => []],
    ],
)]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum token',
    description: 'Enter your Sanctum token.',
)]
class OpenApi
{
}
