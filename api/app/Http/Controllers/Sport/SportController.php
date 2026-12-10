<?php

namespace App\Http\Controllers\Sport;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\SportController\StoreRequest;
use App\Http\Requests\SportController\UpdateRequest;
use App\Services\SportService;

class SportController extends Controller
{
    protected SportService $sportService;

    public function __construct(SportService $sportService)
    {
        $this->sportService = $sportService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            // Call the service to get all sports
            $sports = $this->sportService->getAll();

            return ApiResponse::success(
                'Sports retrieved successfully.',
                $sports,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve sports.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request)
    {
        try {
            // Call the service to create a new sport
            $sport = $this->sportService->create($request->only(['name', 'description']));

            return ApiResponse::success(
                'Sport created successfully.',
                $sport,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to create sport.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            // Call the service to get the sport by ID
            $sport = $this->sportService->getById((int) $id);

            return ApiResponse::success(
                'Sport retrieved successfully.',
                $sport,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve sport.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, int $id)
    {
        try {
            // Call the service to update the sport
            $sport = $this->sportService->update($id, $request->only(['name', 'description']));

            return ApiResponse::success(
                'Sport updated successfully.',
                $sport,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to update sport.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            // Call the service to delete the sport
            $this->sportService->delete((int) $id);

            return ApiResponse::success(
                'Sport deleted successfully.',
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to delete sport.',
                $e->getMessage(),
            );
        }
    }
}
