<?php

namespace App\Services;

use App\Repositories\SportRepository;
use Illuminate\Support\Str;

class SportService
{
    protected SportRepository $sportRepository;

    public function __construct(SportRepository $sportRepository)
    {
        $this->sportRepository = $sportRepository;
    }

    public function getAll()
    {
        return $this->sportRepository->getModel()->all();
    }

    public function getById(int $id)
    {
        return $this->sportRepository->getModel()->findOrFail($id);
    }

    public function create(array $data)
    {
        $data['slug'] = $data['slug'] = Str::slug($data['name']);
        return $this->sportRepository->getModel()->create($data);
    }

    public function update(int $id, array $data)
    {
        $sport = $this->sportRepository->getModel()->findOrFail($id);
        $data['slug'] = $data['slug'] = Str::slug($data['name']);
        $sport->update($data);
        return $sport;
    }

    public function delete(int $id)
    {
        $sport = $this->sportRepository->getModel()->findOrFail($id);
        return $sport->delete();
    }
}
