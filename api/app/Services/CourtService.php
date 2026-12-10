<?php

namespace App\Services;

use App\Contracts\Repositories\CourtRepositoryInterface;
use App\Models\Court;
use App\Models\Facility;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class CourtService
{
    private const DISK = 'public';

    public function __construct(
        protected CourtRepositoryInterface $courtRepository,
    ) {
    }

    public function getByFacility(Facility $facility): Collection
    {
        return $this->courtRepository->getCourtsByFacilityId($facility->id);
    }

    public function create(Facility $facility, array $data): Court
    {
        $court = $this->courtRepository->create([
            ...$data,
            'facility_id' => $facility->id,
        ]);

        // refresh() picks up column defaults (is_active) the insert didn't set.
        return $court->refresh()->load('sport');
    }

    public function update(Court $court, array $data): Court
    {
        $this->courtRepository->update($court, $data);

        return $court->refresh()->load('sport');
    }

    public function delete(Court $court): void
    {
        $this->courtRepository->delete($court);
    }

    /**
     * Set or replace the court's photo. The old file is removed once the
     * new one is saved.
     */
    public function setImage(Court $court, UploadedFile $file): Court
    {
        $old = $court->image_path;
        $path = $file->store("courts/{$court->id}", self::DISK);

        try {
            $court->forceFill(['image_path' => $path])->save();
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($path);

            throw $e;
        }

        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }

        return $court->refresh()->load('sport');
    }

    public function removeImage(Court $court): Court
    {
        $old = $court->image_path;

        if ($old) {
            $court->forceFill(['image_path' => null])->save();
            Storage::disk(self::DISK)->delete($old);
        }

        return $court->refresh()->load('sport');
    }
}
