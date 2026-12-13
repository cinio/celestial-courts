<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CourtBlock;
use App\Models\Facility;
use App\Models\User;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Owners (and staff with manage-schedules) take courts out of booking for
 * events, maintenance or regular groups: one or more courts, once or every
 * week for a number of weeks. Blocks made together share a series_id.
 *
 * A block never silently overlaps a booking: the conflicts are listed, and
 * the owner either cancels those bookings first or skips those dates.
 */
class FacilityBlockService
{
    public function __construct(
        protected ActivityLogger $activityLogger,
    ) {
    }

    /**
     * Blocks on the facility's courts that overlap [from, to) (facility-local).
     */
    public function between(Facility $facility, string $from, string $to): Collection
    {
        $blocks = CourtBlock::query()
            ->with(['court', 'creator'])
            ->whereHas('court', fn ($q) => $q->where('facility_id', $facility->id))
            ->where('start_at', '<', $to)
            ->where('end_at', '>', $from)
            ->orderBy('start_at')
            ->orderBy('court_id')
            ->get();

        // How many blocks are left in each series, so the app can offer "remove all".
        $seriesSizes = CourtBlock::query()
            ->whereIn('series_id', $blocks->pluck('series_id')->filter()->unique())
            ->selectRaw('series_id, COUNT(*) as total')
            ->groupBy('series_id')
            ->pluck('total', 'series_id');

        return $blocks->each(fn (CourtBlock $block) => $block->setAttribute('series_size', (int) ($seriesSizes[$block->series_id] ?? 1)));
    }

    /**
     * @return array{blocks: Collection<int, CourtBlock>, skipped: array<int, string>}
     */
    public function create(Facility $facility, User $actor, array $data): array
    {
        $courts = $facility->courts()->whereIn('id', $data['court_ids'])->orderBy('court_number')->get();

        if ($courts->count() !== count(array_unique($data['court_ids']))) {
            throw ValidationException::withMessages(['court_ids' => ['Pick courts of this facility.']]);
        }

        $weeks = (int) ($data['repeat_weeks'] ?? 1);
        $first = CarbonImmutable::parse($data['date']);
        $occurrences = collect(range(0, $weeks - 1))->map(fn (int $week) => $first->addWeeks($week)->toDateString());

        if ("{$first->toDateString()} {$data['end_time']}" <= LocalTime::nowString()) {
            throw ValidationException::withMessages(['date' => ['The block must end in the future.']]);
        }

        $wanted = $occurrences->flatMap(fn (string $date) => $courts->map(fn ($court) => [
            'court' => $court,
            'start_at' => "{$date} {$data['start_time']}",
            'end_at' => "{$date} {$data['end_time']}",
        ]));

        $conflicts = $wanted->mapWithKeys(fn (array $slot, int $i) => [$i => $this->conflictFor($slot)])->filter();

        if ($conflicts->isNotEmpty() && empty($data['skip_conflicts'])) {
            throw ValidationException::withMessages([
                'conflicts' => $conflicts->values()->all(),
            ]);
        }

        $toCreate = $wanted->reject(fn (array $slot, int $i) => $conflicts->has($i));

        if ($toCreate->isEmpty()) {
            throw ValidationException::withMessages(['conflicts' => ['Every one of those times is already taken.']]);
        }

        $seriesId = (string) Str::uuid();

        $blocks = DB::transaction(fn () => $toCreate->map(fn (array $slot) => CourtBlock::create([
            'court_id' => $slot['court']->id,
            'series_id' => $seriesId,
            'created_by' => $actor->id,
            'start_at' => $slot['start_at'],
            'end_at' => $slot['end_at'],
            'reason' => $data['reason'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]))->values());

        $this->activityLogger->log($facility, $actor, 'block.created', $this->describe('Blocked', $courts, $first, $data, $weeks, $blocks->count()), $blocks->first(), [
            'series_id' => $seriesId,
            'blocks' => $blocks->count(),
            'skipped' => $conflicts->count(),
        ]);

        return ['blocks' => $blocks, 'skipped' => $conflicts->values()->all()];
    }

    /**
     * Remove one block, this and the later ones in its series, or the whole series.
     *
     * @param  'one'|'following'|'series'  $scope
     */
    public function delete(Facility $facility, User $actor, CourtBlock $block, string $scope): int
    {
        $query = CourtBlock::query();

        if ($scope === 'one' || $block->series_id === null) {
            $query->whereKey($block->id);
        } else {
            $query->where('series_id', $block->series_id)
                ->when($scope === 'following', fn ($q) => $q->where('start_at', '>=', $block->start_at));
        }

        $block->loadMissing('court');
        $count = $query->count();
        $query->delete();

        $what = $count === 1
            ? sprintf('%s, %s', $block->court->name, ActivityLogger::timeRange($block->start_at, $block->end_at))
            : sprintf('%d blocks from %s on', $count, ActivityLogger::timeRange($block->start_at, $block->end_at));

        $this->activityLogger->log($facility, $actor, 'block.deleted', "Removed block: {$what}" . ($block->reason ? " ({$block->reason})" : ''), null, [
            'series_id' => $block->series_id,
            'blocks' => $count,
        ]);

        return $count;
    }

    /**
     * Why a court can't be blocked then, or null when it is free.
     */
    private function conflictFor(array $slot): ?string
    {
        $court = $slot['court'];
        $when = ActivityLogger::timeRange(CarbonImmutable::parse($slot['start_at']), CarbonImmutable::parse($slot['end_at']));

        $booking = Booking::query()
            ->with('user')
            ->where('court_id', $court->id)
            ->occupying()
            ->where('start_at', '<', $slot['end_at'])
            ->where('end_at', '>', $slot['start_at'])
            ->first();

        if ($booking) {
            return sprintf('%s, %s: booked by %s (%s)', $court->name, $when, $booking->user?->name ?? $booking->guest_name ?? 'a guest', $booking->booking_number);
        }

        $block = $court->blocks()
            ->where('start_at', '<', $slot['end_at'])
            ->where('end_at', '>', $slot['start_at'])
            ->first();

        return $block ? sprintf('%s, %s: already blocked%s', $court->name, $when, $block->reason ? " ({$block->reason})" : '') : null;
    }

    private function describe(string $verb, Collection $courts, CarbonImmutable $first, array $data, int $weeks, int $created): string
    {
        $times = CarbonImmutable::parse("{$first->toDateString()} {$data['start_time']}");
        $range = $times->format('g:i') . '–' . CarbonImmutable::parse("{$first->toDateString()} {$data['end_time']}")->format('g:i A');
        $when = $weeks > 1
            ? sprintf('%ss %s, %d weeks from %s', $first->format('l'), $range, $weeks, $first->format('M j'))
            : sprintf('%s %s', $first->format('D M j,'), $range);

        return sprintf(
            '%s %s%s: %s (%d %s)',
            $verb,
            $courts->pluck('name')->join(', '),
            !empty($data['reason']) ? " for {$data['reason']}" : '',
            $when,
            $created,
            $created === 1 ? 'block' : 'blocks',
        );
    }
}
