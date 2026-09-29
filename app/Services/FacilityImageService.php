<?php

namespace App\Services;

use App\Contracts\Repositories\FacilityImageRepositoryInterface;

class FacilityImageService
{
    protected FacilityImageRepositoryInterface $facilityImageRepository;

    public function __construct(FacilityImageRepositoryInterface $facilityImageRepository)
    {
        $this->facilityImageRepository = $facilityImageRepository;
    }

    public function getAll()
    {
        return $this->facilityImageRepository->getModel()->all();
    }

    public function getById(int $id)
    {
        return $this->facilityImageRepository->getModel()->findOrFail($id);
    }

    public function getByFacilityId(int $facilityId)
    {
        return $this->facilityImageRepository->getModel()->where('facility_id', $facilityId)->get();
    }

    public function getByFacilityIdAndImageId(int $facilityId, int $imageId)
    {
        return $this->facilityImageRepository->getModel()
            ->where('facility_id', $facilityId)
            ->where('id', $imageId)
            ->firstOrFail();
    }

    public function upload(array $data)
    {
        $image = $data['image'];

        // Store the uploaded file
        $path = $image->store('facilities', 'public');

        // Get the next sort order for this facility
        $sortOrder = $this->facilityImageRepository
            ->getModel()
            ->where('facility_id', $data['id'])
            ->max('sort_order') + 1;

        // Save the image information
        return $this->facilityImageRepository->getModel()->create([
            'facility_id' => $data['id'],
            'image_url' => $path,
            'alt_text' => $data['alt_text'] ?? null,
            'sort_order' => $sortOrder,
        ]);
    }

    public function delete(int $id)
    {
        $facilityImage = $this->facilityImageRepository->getModel()->findOrFail($id);
        return $facilityImage->delete();
    }

    public function update(int $id, array $data)
    {
        $facilityImage = $this->facilityImageRepository
            ->getModel()
            ->findOrFail($id);

        if (!empty($data['is_primary'])) {
            $this->facilityImageRepository->getModel()
                ->where('facility_id', $facilityImage->facility_id)
                ->where('id', '!=', $id)
                ->update(['is_primary' => false]);
        }

        $facilityImage->update($data);

        return $facilityImage;
    }

    public function sort(int $facilityId, int $imageId, int $sortOrder)
    {
        $facilityImage = $this->getByFacilityIdAndImageId($facilityId, $imageId);

        $oldSortOrder = $facilityImage->sort_order;

        // No changes needed if the position is the same
        if ($oldSortOrder === $sortOrder) {
            return $facilityImage;
        }

        $query = $this->facilityImageRepository
            ->getModel()
            ->where('facility_id', $facilityId);

        // Moving the image upward
        if ($sortOrder < $oldSortOrder) {
            $query->whereBetween('sort_order', [$sortOrder, $oldSortOrder - 1])
                ->increment('sort_order');
        }

        // Moving the image downward
        else {
            $query->whereBetween('sort_order', [$oldSortOrder + 1, $sortOrder])
                ->decrement('sort_order');
        }

        // Update the selected image's position
        $facilityImage->sort_order = $sortOrder;
        $facilityImage->save();

        return $facilityImage;
    }
}
