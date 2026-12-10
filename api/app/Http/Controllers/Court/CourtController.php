<?php

namespace App\Http\Controllers\Court;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourtController\StoreRequest;
use App\Http\Requests\CourtController\UpdateRequest;
use App\Models\Court;
use App\Services\CourtService;

class CourtController extends Controller
{
    protected CourtService $courtService;

    public function __construct(CourtService $courtService)
    {
        $this->courtService = $courtService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $courts = $this->courtService->getCourtByOwnerId(auth()->id());
            return ApiResponse::success(
                'Courts retrieved successfully.',
                $courts,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve courts.',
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
            $data = $request->all();
            $court = $this->courtService->create($data);
            return ApiResponse::success(
                'Court created successfully.',
                $court,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to create court.',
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
            $court = $this->courtService->getById($id);
            return ApiResponse::success(
                'Court retrieved successfully.',
                $court,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve court.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, Court $court)
    {
        try {
            $data = $request->all();
            $court = $this->courtService->update($court, $data);
            return ApiResponse::success(
                'Court updated successfully.',
                $court,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to update court.',
                $e->getMessage(),
            );
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Court $court)
    {
        try {
            $this->courtService->delete($court);
            return ApiResponse::success(
                'Court deleted successfully.',
                null,
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to delete court.',
                $e->getMessage(),
            );
        }
    }
}
