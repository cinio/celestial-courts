<?php

namespace App\Http\Controllers\Court;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourtImageController\StoreRequest;
use App\Http\Resources\CourtResource;
use App\Models\Court;
use App\Services\CourtService;
use Illuminate\Http\JsonResponse;

/**
 * A court has one photo: POST sets or replaces it, DELETE removes it.
 */
class CourtImageController extends Controller
{
    public function __construct(
        protected CourtService $courtService,
    ) {
    }

    public function store(StoreRequest $request, Court $court): JsonResponse
    {
        $court = $this->courtService->setImage($court, $request->file('image'));

        return ApiResponse::success('Court photo saved successfully.', new CourtResource($court));
    }

    public function destroy(Court $court): JsonResponse
    {
        $this->authorize('update', $court);

        $court = $this->courtService->removeImage($court);

        return ApiResponse::success('Court photo removed successfully.', new CourtResource($court));
    }
}
