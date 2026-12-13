<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonPeriod;
use Filament\Widgets\ChartWidget;

/**
 * Bookings per day (by play date) across all facilities.
 */
class BookingsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Bookings per day';

    protected ?string $description = 'Across all facilities, by play date. Excludes expired holds and cancellations.';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '30';

    protected function getFilters(): ?array
    {
        return [
            '7' => 'Last 7 days',
            '30' => 'Last 30 days',
            '90' => 'Last 90 days',
        ];
    }

    protected function getData(): array
    {
        $days = (int) ($this->filter ?? 30);
        $from = today()->subDays($days - 1);

        $counts = Booking::query()
            ->whereIn('status', [...BookingStatus::earning(), BookingStatus::NoShow->value])
            ->whereBetween('start_at', [$from, today()->endOfDay()])
            ->selectRaw('DATE(start_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $period = collect(CarbonPeriod::create($from, today()));

        return [
            'datasets' => [
                [
                    'label' => 'Bookings',
                    'data' => $period->map(fn ($date) => (int) ($counts[$date->toDateString()] ?? 0))->all(),
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $period->map(fn ($date) => $date->format('M j'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
