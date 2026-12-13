<?php

namespace App\Http\Controllers\Geocoding;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GeocodingController\SearchRequest;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;

class GeocodingController extends Controller
{
    public function __construct(
        protected GeocodingService $geocodingService,
    ) {
    }

    /**
     * Places matching a name or address, with coordinates: for searching
     * near a place, and for a facility's location from its address.
     */
    public function search(SearchRequest $request): JsonResponse
    {
        return ApiResponse::success(
            'Places retrieved successfully.',
            $this->geocodingService->search($request->validated('q')),
        );
    }
}
