<?php

namespace App\Http\Controllers\Court;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourtController\StoreRequest;
use App\Http\Requests\CourtController\UpdateRequest;
use App\Http\Resources\CourtResource;
use App\Models\Court;
use App\Models\Facility;
use App\Services\CourtService;
use Illuminate\Http\JsonResponse;

/**
 * Shallow nesting: list/create under /facilities/{facility}/courts,
 * show/update/delete at /courts/{court}.
 */
class CourtController extends Controller
{
    public function __construct(
        protected CourtService $courtService,
    ) {
    }

    public function index(Facility $facility): JsonResponse
    {
        return ApiResponse::success(
            'Courts retrieved successfully.',
            CourtResource::collection($this->courtService->getByFacility($facility)),
        );
    }

    public function store(StoreRequest $request, Facility $facility): JsonResponse
    {
        $court = $this->courtService->create($facility, $request->validated());

        return ApiResponse::success('Court created successfully.', new CourtResource($court), 201);
    }

    public function show(Court $court): JsonResponse
    {
        return ApiResponse::success('Court retrieved successfully.', new CourtResource($court->load('sport')));
    }

    public function update(UpdateRequest $request, Court $court): JsonResponse
    {
        $court = $this->courtService->update($court, $request->validated());

        return ApiResponse::success('Court updated successfully.', new CourtResource($court));
    }

    public function destroy(Court $court): JsonResponse
    {
        $this->authorize('delete', $court);

        $this->courtService->delete($court);

        return ApiResponse::success('Court deleted successfully.');
    }
}
