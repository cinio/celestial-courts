<?php

namespace App\Services;

use App\Contracts\Repositories\CourtRepositoryInterface;
use App\Models\Court;

class CourtService
{
    protected CourtRepositoryInterface $courtRepository;

    public function __construct(CourtRepositoryInterface $courtRepository)
    {
        $this->courtRepository = $courtRepository;
    }

    public function create(array $data)
    {
        return $this->courtRepository->create($data);
    }

    public function update(Court $court, array $data)
    {
        return $this->courtRepository->update($court, $data);
    }

    public function delete(Court $court)
    {
        return $this->courtRepository->delete($court);
    }

    public function getAll()
    {
        return $this->courtRepository->all();
    }

    public function getById(int $id)
    {
        return $this->courtRepository->find($id);
    }

    public function getCourtsByFacilityId(string $facilityId)
    {
        return $this->courtRepository->getCourtsByFacilityId($facilityId);
    }

    public function getCourtByOwnerId(string $ownerId)
    {
        return $this->courtRepository->getCourtByOwnerId($ownerId);
    }
}
