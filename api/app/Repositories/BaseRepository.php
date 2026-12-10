<?php

namespace App\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

abstract class BaseRepository
{
    protected Model $model;

    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    /**
     * Get the Eloquent model.
     */
    public function getModel(): Model
    {
        return $this->model;
    }

    /**
     * Get a new query builder.
     */
    public function query(): Builder
    {
        return $this->model->newQuery();
    }

    /**
     * Get all records.
     */
    public function all(): Collection
    {
        return $this->model->all();
    }

    /**
     * Find a record by ID.
     */
    public function find(int $id): ?Model
    {
        return $this->model->find($id);
    }

    /**
     * Find a record by ID or throw a ModelNotFoundException.
     */
    public function findOrFail(int $id): Model
    {
        return $this->model->findOrFail($id);
    }

    /**
     * Create a new record.
     */
    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    /**
     * Create multiple records.
     *
     * @return Collection<int, Model>
     */
    public function createMany(array $data): Collection
    {
        $models = new Collection();

        foreach ($data as $item) {
            $models->push($this->model->create($item));
        }

        return $models;
    }

    /**
     * Update a record.
     */
    public function update(Model $model, array $data): bool
    {
        return $model->update($data);
    }

    /**
     * Create or update a record.
     */
    public function updateOrCreate(
        array $attributes,
        array $values = [],
    ): Model {
        return $this->model->updateOrCreate(
            $attributes,
            $values,
        );
    }

    /**
     * Delete a record.
     */
    public function delete(Model $model): bool
    {
        return $model->delete();
    }

    /**
     * Restore a soft-deleted record.
     */
    public function restore(Model $model): bool
    {
        return $model->restore();
    }

    /**
     * Check if a record exists by ID.
     */
    public function exists(int $id): bool
    {
        return $this->model
            ->newQuery()
            ->whereKey($id)
            ->exists();
    }

    /**
     * Count records.
     */
    public function count(): int
    {
        return $this->model->count();
    }

    /**
     * Get records matching conditions.
     */
    public function where(array $conditions): Collection
    {
        return $this->model
            ->where($conditions)
            ->get();
    }

    /**
     * Get the first record matching conditions.
     */
    public function firstWhere(array $conditions): ?Model
    {
        return $this->model
            ->where($conditions)
            ->first();
    }

    /**
     * Get the first record matching conditions or fail.
     */
    public function firstWhereOrFail(array $conditions): Model
    {
        return $this->model
            ->where($conditions)
            ->firstOrFail();
    }

    /**
     * Paginate records.
     */
    public function paginate(
        int $perPage = 15,
        array $columns = ['*'],
        string $pageName = 'page',
        ?int $page = null,
    ) {
        return $this->model->paginate(
            $perPage,
            $columns,
            $pageName,
            $page,
        );
    }

    /**
     * Get records with relationships.
     */
    public function with(array $relations): Collection
    {
        return $this->model
            ->with($relations)
            ->get();
    }

    /**
     * Get a record by ID with relationships.
     */
    public function findWith(
        int $id,
        array $relations,
    ): ?Model {
        return $this->model
            ->with($relations)
            ->find($id);
    }

    /**
     * Get a record by ID or fail with relationships.
     */
    public function findWithOrFail(
        int $id,
        array $relations,
    ): Model {
        return $this->model
            ->with($relations)
            ->findOrFail($id);
    }
}
