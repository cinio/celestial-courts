<?php

namespace App\Http\Controllers\Booking;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookingController\AvailabilityRequest;
use App\Models\Court;
use App\Models\Facility;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class AvailabilityController extends Controller
{
    public function __construct(
        protected AvailabilityService $availabilityService,
    ) {
    }

    public function court(AvailabilityRequest $request, Court $court): JsonResponse
    {
        $court->loadMissing('facility');
        $this->authorize('view', $court->facility);
        $date = CarbonImmutable::parse($request->validated('date'));

        return ApiResponse::success('Availability retrieved successfully.', [
            'date' => $date->toDateString(),
            'court_id' => $court->id,
            'slots' => $this->availabilityService->slotsForCourt($court, $date),
        ]);
    }

    public function facility(AvailabilityRequest $request, Facility $facility): JsonResponse
    {
        $this->authorize('view', $facility);
        $date = CarbonImmutable::parse($request->validated('date'));
        $sportId = $request->validated('sport_id');

        return ApiResponse::success('Availability retrieved successfully.', [
            'date' => $date->toDateString(),
            'facility_id' => $facility->id,
            'courts' => $this->availabilityService
                ->slotsForFacility($facility, $date, $sportId ? (int) $sportId : null)
                ->map(fn (array $entry) => [
                    'id' => $entry['court']->id,
                    'name' => $entry['court']->name,
                    'court_number' => $entry['court']->court_number,
                    'sport' => $entry['court']->sport ? ['id' => $entry['court']->sport->id, 'name' => $entry['court']->sport->name] : null,
                    'slots' => $entry['slots'],
                ])
                ->values(),
        ]);
    }
}
