<?php

namespace App\Services;

use App\Contracts\Repositories\SportRepositoryInterface;
use App\Models\Sport;
use App\Support\Slug;
use Illuminate\Support\Collection;

class SportService
{
    public function __construct(
        protected SportRepositoryInterface $sportRepository,
    ) {
    }

    public function getAll(): Collection
    {
        return $this->sportRepository->query()->orderBy('name')->get();
    }

    public function create(array $data): Sport
    {
        return $this->sportRepository->create([
            ...$data,
            'slug' => $this->uniqueSlug($data['name']),
        ])->refresh(); // picks up column defaults such as is_active
    }

    public function update(Sport $sport, array $data): Sport
    {
        if (isset($data['name']) && $data['name'] !== $sport->name) {
            $data['slug'] = $this->uniqueSlug($data['name'], $sport->id);
        }

        $this->sportRepository->update($sport, $data);

        return $sport->refresh();
    }

    public function delete(Sport $sport): void
    {
        $this->sportRepository->delete($sport);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        return Slug::unique(Sport::withTrashed(), $name, $ignoreId);
    }
}
