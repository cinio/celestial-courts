<?php

namespace App\Services;

use App\Contracts\Repositories\FacilityOperatingHourRepositoryInterface;
use App\Models\Facility;
use App\Models\FacilityOperatingHour;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FacilityOperatingHourService
{
    public function __construct(
        protected FacilityOperatingHourRepositoryInterface $facilityOperatingHourRepository,
    ) {
    }

    public function getByFacility(Facility $facility): Collection
    {
        return $this->facilityOperatingHourRepository->getOperatingHoursByFacilityId($facility->id);
    }

    /**
     * Save the whole week at once. A day without open/close times is closed.
     *
     * @param  array<int, array{day_of_week: int, open_time?: ?string, close_time?: ?string}>  $days
     */
    public function upsertWeek(Facility $facility, array $days): Collection
    {
        DB::transaction(function () use ($facility, $days) {
            foreach ($days as $day) {
                $openTime = $day['open_time'] ?? null;
                $closeTime = $day['close_time'] ?? null;

                $this->facilityOperatingHourRepository->updateOrCreate(
                    [
                        'facility_id' => $facility->id,
                        'day_of_week' => $day['day_of_week'],
                    ],
                    [
                        'open_time' => $openTime,
                        'close_time' => $closeTime,
                        'is_closed' => $openTime === null,
                    ],
                );
            }
        });

        return $this->getByFacility($facility);
    }

    /**
     * Change one day. Null open/close times close the day.
     */
    public function update(FacilityOperatingHour $hour, array $data): FacilityOperatingHour
    {
        $openTime = $data['open_time'] ?? null;

        $this->facilityOperatingHourRepository->update($hour, [
            'open_time' => $openTime,
            'close_time' => $data['close_time'] ?? null,
            'is_closed' => $openTime === null,
        ]);

        return $hour->refresh();
    }

    /**
     * Hard delete: (facility_id, day_of_week) is unique, so a soft-deleted
     * row would block saving that day again. A day without a row is closed.
     */
    public function delete(FacilityOperatingHour $hour): void
    {
        $hour->forceDelete();
    }
}
