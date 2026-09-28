<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Services\FacilityImageService;
use Illuminate\Http\Request;

class FacilityImageSortController extends Controller
{
    protected FacilityImageService $facilityImageService;

    public function __construct(FacilityImageService $facilityImageService)
    {
        $this->facilityImageService = $facilityImageService;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, string $facilityId, string $id)
    {
        try {
            // Call the service to sort the facility image
            $this->facilityImageService->sort($facilityId, $id, $request->input('sort_order'));

            return response()->json([
                'message' => 'Facility image sorted successfully.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to sort facility image.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
