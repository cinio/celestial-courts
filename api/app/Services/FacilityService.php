<?php

namespace App\Services;

use App\Contracts\Repositories\FacilityRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class FacilityService
{
    protected FacilityRepositoryInterface $facilityRepository;

    public function __construct(FacilityRepositoryInterface $facilityRepository)
    {
        $this->facilityRepository = $facilityRepository;
    }

    public function getAll()
    {
        return $this->facilityRepository->getModel()->all();
    }

    public function getById(int $id)
    {
        return $this->facilityRepository->getModel()->findOrFail($id);
    }

    public function create(array $data)
    {
        $data['owner_id'] = Auth::id();
        $data['slug'] = strtolower(str_replace(' ', '-', $data['name']));
        return $this->facilityRepository->getModel()->create($data);
    }

    public function update(int $id, array $data)
    {
        $facility = $this->facilityRepository->getModel()->findOrFail($id);
        $data['slug'] = Str::slug($data['name']);
        $facility->update($data);
        return $facility;
    }

    public function delete(int $id)
    {
        $facility = $this->facilityRepository->getModel()->findOrFail($id);
        $facility->delete();
        return true;
    }
}
