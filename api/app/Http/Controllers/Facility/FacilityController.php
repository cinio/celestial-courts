<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Services\ActivityLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\FacilityController\SearchRequest;
use App\Http\Requests\FacilityController\StoreRequest;
use App\Http\Requests\FacilityController\UpdateRequest;
use App\Http\Resources\FacilityResource;
use App\Models\Facility;
use App\Services\FacilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FacilityController extends Controller
{
    public function __construct(
        protected FacilityService $facilityService,
    ) {
    }

    /**
     * Cities with facilities, for the area filter on search.
     */
    public function cities(Request $request): JsonResponse
    {
        $user = $request->user();

        return ApiResponse::success(
            'Cities retrieved successfully.',
            $this->facilityService->cities($user->seesOnlyOwnFacilities() ? $user : null),
        );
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
        $user = $request->user();

        return ApiResponse::paginated(
            'Facilities retrieved successfully.',
            $this->facilityService->search(
                $filters,
                (int) ($filters['per_page'] ?? 20),
                (int) ($filters['page'] ?? 1),
                $user->seesOnlyOwnFacilities() ? $user : null,
            ),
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
        $this->authorize('view', $facility);

        return ApiResponse::success(
            'Facility retrieved successfully.',
            new FacilityResource($this->facilityService->loadDetails($facility)),
        );
    }

    public function update(UpdateRequest $request, Facility $facility): JsonResponse
    {
        $facility = $this->facilityService->update($facility, $request->validated());
        ActivityLogger::record($facility, 'facility.updated', 'Changed the facility details', $facility, ['fields' => array_keys($request->validated())]);

        return ApiResponse::success('Facility updated successfully.', new FacilityResource($facility));
    }

    public function destroy(Facility $facility): JsonResponse
    {
        $this->authorize('delete', $facility);

        $this->facilityService->delete($facility);

        return ApiResponse::success('Facility deleted successfully.');
    }
}
