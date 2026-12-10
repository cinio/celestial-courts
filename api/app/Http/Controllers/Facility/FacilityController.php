<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\FacilityController\SearchRequest;
use App\Http\Requests\FacilityController\StoreRequest;
use App\Http\Requests\FacilityController\UpdateRequest;
use App\Http\Resources\FacilityResource;
use App\Models\Facility;
use App\Services\FacilityService;
use Illuminate\Http\JsonResponse;

class FacilityController extends Controller
{
    public function __construct(
        protected FacilityService $facilityService,
    ) {
    }

    /**
     * Customer search (paginated, active facilities only).
     * ?mine=1 instead lists every facility the user owns or works at, unpaginated.
     */
    public function index(SearchRequest $request): JsonResponse
    {
        if ($request->boolean('mine')) {
            return ApiResponse::success(
                'Facilities retrieved successfully.',
                FacilityResource::collection($this->facilityService->getAll($request->user())),
            );
        }

        $filters = $request->validated();

        return ApiResponse::paginated(
            'Facilities retrieved successfully.',
            $this->facilityService->search($filters, (int) ($filters['per_page'] ?? 20), (int) ($filters['page'] ?? 1)),
            FacilityResource::class,
        );
    }

    /**
     * Only facility owners (and admins) reach this: see the route middleware.
     */
    public function store(StoreRequest $request): JsonResponse
    {
        $facility = $this->facilityService->create($request->user(), $request->validated());

        return ApiResponse::success('Facility created successfully.', new FacilityResource($facility), 201);
    }

    public function show(Facility $facility): JsonResponse
    {
        return ApiResponse::success(
            'Facility retrieved successfully.',
            new FacilityResource($this->facilityService->loadDetails($facility)),
        );
    }

    public function update(UpdateRequest $request, Facility $facility): JsonResponse
    {
        $facility = $this->facilityService->update($facility, $request->validated());

        return ApiResponse::success('Facility updated successfully.', new FacilityResource($facility));
    }

    public function destroy(Facility $facility): JsonResponse
    {
        $this->authorize('delete', $facility);

        $this->facilityService->delete($facility);

        return ApiResponse::success('Facility deleted successfully.');
    }
}
