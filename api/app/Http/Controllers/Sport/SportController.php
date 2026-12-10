<?php

namespace App\Http\Controllers\Sport;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\SportController\StoreRequest;
use App\Http\Requests\SportController\UpdateRequest;
use App\Http\Resources\SportResource;
use App\Models\Sport;
use App\Services\SportService;
use Illuminate\Http\JsonResponse;

/**
 * Anyone signed in can read sports; only admins can change them (route middleware).
 */
class SportController extends Controller
{
    public function __construct(
        protected SportService $sportService,
    ) {
    }

    public function index(): JsonResponse
    {
        return ApiResponse::success(
            'Sports retrieved successfully.',
            SportResource::collection($this->sportService->getAll()),
        );
    }

    public function store(StoreRequest $request): JsonResponse
    {
        $sport = $this->sportService->create($request->validated());

        return ApiResponse::success('Sport created successfully.', new SportResource($sport), 201);
    }

    public function show(Sport $sport): JsonResponse
    {
        return ApiResponse::success('Sport retrieved successfully.', new SportResource($sport));
    }

    public function update(UpdateRequest $request, Sport $sport): JsonResponse
    {
        $sport = $this->sportService->update($sport, $request->validated());

        return ApiResponse::success('Sport updated successfully.', new SportResource($sport));
    }

    public function destroy(Sport $sport): JsonResponse
    {
        $this->sportService->delete($sport);

        return ApiResponse::success('Sport deleted successfully.');
    }
}
