<?php

namespace App\Services;

use App\Contracts\Repositories\FacilityImageRepositoryInterface;
use App\Models\Facility;
use App\Models\FacilityImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Images are ordered by sort_order, which runs 1..n with no gaps.
 * At most one image per facility is primary; the first upload is.
 */
class FacilityImageService
{
    private const DISK = 'public';

    public function __construct(
        protected FacilityImageRepositoryInterface $facilityImageRepository,
    ) {
    }

    public function getByFacility(Facility $facility): Collection
    {
        return $this->imagesOf($facility)->get();
    }

    public function upload(Facility $facility, UploadedFile $file, ?string $altText = null): FacilityImage
    {
        $path = $file->store("facilities/{$facility->id}", self::DISK);

        try {
            return DB::transaction(function () use ($facility, $path, $altText) {
                $count = $this->imagesOf($facility)->lockForUpdate()->count();

                return $this->facilityImageRepository->create([
                    'facility_id' => $facility->id,
                    'image_url' => $path,
                    'alt_text' => $altText,
                    'sort_order' => $count + 1,
                    'is_primary' => $count === 0,
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($path);

            throw $e;
        }
    }

    public function update(FacilityImage $image, array $data): FacilityImage
    {
        DB::transaction(function () use ($image, $data) {
            if (!empty($data['is_primary'])) {
                $this->imagesOf($image->facility_id)
                    ->whereKeyNot($image->id)
                    ->update(['is_primary' => false]);
            }

            $this->facilityImageRepository->update($image, $data);
        });

        return $image->refresh();
    }

    /**
     * Delete the row and the file, then close the gap in sort_order.
     */
    public function delete(FacilityImage $image): void
    {
        DB::transaction(function () use ($image) {
            $this->imagesOf($image->facility_id)
                ->where('sort_order', '>', $image->sort_order)
                ->decrement('sort_order');

            // Hard delete: a soft-deleted row would point at a missing file.
            $image->forceDelete();

            if ($image->is_primary) {
                $this->imagesOf($image->facility_id)
                    ->orderBy('sort_order')
                    ->limit(1)
                    ->update(['is_primary' => true]);
            }
        });

        Storage::disk(self::DISK)->delete($image->image_url);
    }

    /**
     * Move an image to $position (1-based), shifting the others.
     */
    public function move(FacilityImage $image, int $position): FacilityImage
    {
        DB::transaction(function () use ($image, $position) {
            $count = $this->imagesOf($image->facility_id)->lockForUpdate()->count();
            $position = max(1, min($position, $count));
            $current = $image->sort_order;

            if ($position === $current) {
                return;
            }

            $others = $this->imagesOf($image->facility_id)->whereKeyNot($image->id);

            if ($position < $current) {
                $others->whereBetween('sort_order', [$position, $current - 1])->increment('sort_order');
            } else {
                $others->whereBetween('sort_order', [$current + 1, $position])->decrement('sort_order');
            }

            $this->facilityImageRepository->update($image, ['sort_order' => $position]);
        });

        return $image->refresh();
    }

    private function imagesOf(Facility|int $facility)
    {
        $facilityId = $facility instanceof Facility ? $facility->id : $facility;

        return $this->facilityImageRepository->query()
            ->where('facility_id', $facilityId)
            ->orderBy('sort_order');
    }
}
