<?php

namespace App\OpenApi\Components;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Facility',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'owner_id', type: 'integer', example: 2),
        new OA\Property(property: 'name', type: 'string', example: 'Celestial Sports Center'),
        new OA\Property(property: 'slug', type: 'string', example: 'celestial-sports-center'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'address', type: 'string', example: '123 Rizal Ave'),
        new OA\Property(property: 'city', type: 'string', example: 'Makati'),
        new OA\Property(property: 'province', type: 'string', nullable: true, example: 'Metro Manila'),
        new OA\Property(property: 'postal_code', type: 'string', nullable: true, example: '1200'),
        new OA\Property(property: 'latitude', type: 'number', format: 'float', nullable: true, example: 14.5547),
        new OA\Property(property: 'longitude', type: 'number', format: 'float', nullable: true, example: 121.0244),
        new OA\Property(property: 'phone', type: 'string', nullable: true),
        new OA\Property(property: 'email', type: 'string', nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'price_range', ref: '#/components/schemas/PriceRange', description: 'In search results and the detail.'),
        new OA\Property(property: 'cover_image', ref: '#/components/schemas/FacilityImage', nullable: true, description: 'In search results and with mine=1: the primary image, or null.'),
        new OA\Property(property: 'membership', description: 'Only with mine=1: your role here and what you may do.', properties: [
            new OA\Property(property: 'role', type: 'string', enum: ['owner', 'staff']),
            new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(ref: '#/components/schemas/StaffPermissionSlug')),
        ], type: 'object'),
        new OA\Property(property: 'available_courts', description: 'Only when searching a time range: courts free for the whole range.', type: 'array', items: new OA\Items(properties: [
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(property: 'name', type: 'string', example: 'Badminton Court 1'),
            new OA\Property(property: 'court_number', type: 'integer', nullable: true),
            new OA\Property(property: 'image_url', type: 'string', format: 'uri', nullable: true),
            new OA\Property(property: 'sport', properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'name', type: 'string'),
            ], type: 'object', nullable: true),
            new OA\Property(property: 'start_at', type: 'string', example: '2030-06-10 17:00'),
            new OA\Property(property: 'end_at', type: 'string', example: '2030-06-10 20:00'),
            new OA\Property(property: 'total_price', type: 'string', example: '1200.00'),
            new OA\Property(property: 'currency', type: 'string', example: 'PHP'),
        ])),
        new OA\Property(property: 'distance_km', type: 'number', example: 1.2, description: 'Only when searching near lat/lng.'),
    ],
)]
class FacilitySchema
{
}
