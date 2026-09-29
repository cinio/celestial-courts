<?php

namespace App\Services;

use App\Contracts\Repositories\FacilityOperatingHourRepositoryInterface;
use App\Contracts\Repositories\FacilityRepositoryInterface;

class FacilityOperatingHourServiceService
{
    protected FacilityOperatingHourRepositoryInterface $facilityOperatingHourRepository;
    protected FacilityRepositoryInterface $facilityRepository;

    public function __construct(
        FacilityOperatingHourRepositoryInterface $facilityOperatingHourRepository,
        FacilityRepositoryInterface $facilityRepository,
    ) {
        $this->facilityOperatingHourRepository = $facilityOperatingHourRepository;
        $this->facilityRepository = $facilityRepository;
    }

    public function getOperatingHoursByFacilityId(int $facilityId)
    {
        return $this->facilityOperatingHourRepository->getOperatingHoursByFacilityId($facilityId);
    }

    public function create(int $facilityId, array $data)
    {
        $model = $this->facilityOperatingHourRepository;

        $operatingHours = [];

        foreach ($data as $item) {
            $operatingHours[] = $model->updateOrCreate(
                [
                    'facility_id' => $facilityId,
                    'day_of_week' => $item['day_of_week'],
                ],
                [
                    'open_time' => $item['open_time'] ?? null,
                    'close_time' => $item['close_time'] ?? null,
                ],
            );
        }

        return $operatingHours;
    }
}
