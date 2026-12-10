<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\FacilityImageController\SortRequest;
use App\Http\Requests\FacilityImageController\StoreRequest;
use App\Http\Requests\FacilityImageController\UpdateRequest;
use App\Http\Resources\FacilityImageResource;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Services\FacilityImageService;
use Illuminate\Http\JsonResponse;

/**
 * Routes use scoped bindings, so an {image} that belongs to another facility is a 404.
 */
class FacilityImageController extends Controller
{
    public function __construct(
        protected FacilityImageService $facilityImageService,
    ) {
    }

    public function index(Facility $facility): JsonResponse
    {
        return ApiResponse::success(
            'Facility images retrieved successfully.',
            FacilityImageResource::collection($this->facilityImageService->getByFacility($facility)),
        );
    }

    public function store(StoreRequest $request, Facility $facility): JsonResponse
    {
        $image = $this->facilityImageService->upload(
            $facility,
            $request->file('image'),
            $request->validated('alt_text'),
        );

        return ApiResponse::success('Facility image uploaded successfully.', new FacilityImageResource($image), 201);
    }

    public function show(Facility $facility, FacilityImage $image): JsonResponse
    {
        return ApiResponse::success('Facility image retrieved successfully.', new FacilityImageResource($image));
    }

    public function update(UpdateRequest $request, Facility $facility, FacilityImage $image): JsonResponse
    {
        $image = $this->facilityImageService->update($image, $request->validated());

        return ApiResponse::success('Facility image updated successfully.', new FacilityImageResource($image));
    }

    public function destroy(Facility $facility, FacilityImage $image): JsonResponse
    {
        $this->authorize('update', $facility);

        $this->facilityImageService->delete($image);

        return ApiResponse::success('Facility image deleted successfully.');
    }

    public function sort(SortRequest $request, Facility $facility, FacilityImage $image): JsonResponse
    {
        $this->facilityImageService->move($image, $request->validated('sort_order'));

        return ApiResponse::success(
            'Facility image moved successfully.',
            FacilityImageResource::collection($this->facilityImageService->getByFacility($facility)),
        );
    }
}
