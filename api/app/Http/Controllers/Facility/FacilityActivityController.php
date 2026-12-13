<?php

namespace App\Http\Controllers\Facility;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use App\Models\Facility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The owner's log of what they and their staff did at the facility.
 */
class FacilityActivityController extends Controller
{
    public const AREAS = ['booking', 'block', 'court', 'pricing', 'hours', 'facility', 'staff'];

    /**
     * GET ?user_id= &area=booking|block|court|pricing|hours|facility|staff &from=Y-m-d &to=Y-m-d &page=
     */
    public function index(Request $request, Facility $facility): JsonResponse
    {
        $this->authorize('viewActivity', $facility);

        $filters = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'area' => ['nullable', Rule::in(self::AREAS)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $logs = ActivityLog::query()
            ->with('user')
            ->where('facility_id', $facility->id)
            ->when($filters['user_id'] ?? null, fn ($q, $userId) => $q->where('user_id', $userId))
            ->when($filters['area'] ?? null, fn ($q, $area) => $q->where('action', 'like', "{$area}.%"))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->latest('created_at')
            ->latest('id')
            ->paginate((int) ($filters['per_page'] ?? 30));

        return ApiResponse::paginated('Activity retrieved successfully.', $logs, ActivityLogResource::class);
    }
}
