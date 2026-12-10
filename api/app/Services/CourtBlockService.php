<?php

namespace App\Services;

use App\Contracts\Repositories\CourtBlockRepositoryInterface;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\User;
use Illuminate\Support\Collection;

class CourtBlockService
{
    public function __construct(
        protected CourtBlockRepositoryInterface $courtBlockRepository,
    ) {
    }

    /**
     * Blocks that overlap [$from, $to), either end open. Values are
     * facility-local "Y-m-d H:i" strings.
     */
    public function getByCourt(Court $court, ?string $from = null, ?string $to = null): Collection
    {
        return $court->blocks()
            ->when($from, fn ($query) => $query->where('end_at', '>', $from))
            ->when($to, fn ($query) => $query->where('start_at', '<', $to))
            ->orderBy('start_at')
            ->get();
    }

    public function create(Court $court, User $creator, array $data): CourtBlock
    {
        return $this->courtBlockRepository->create([
            ...$data,
            'court_id' => $court->id,
            'created_by' => $creator->id,
        ]);
    }

    public function update(CourtBlock $block, array $data): CourtBlock
    {
        $this->courtBlockRepository->update($block, $data);

        return $block->refresh();
    }

    public function delete(CourtBlock $block): void
    {
        $this->courtBlockRepository->delete($block);
    }
}
