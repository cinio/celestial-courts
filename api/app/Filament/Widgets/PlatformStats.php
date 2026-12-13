<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/**
 * Platform-wide totals for the admin dashboard.
 */
class PlatformStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $monthStart = now()->startOfMonth();
        $lastMonth = [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()];

        $withRole = fn (UserRole $role) => User::whereHas('roles', fn ($query) => $query->where('slug', $role->value));

        $customers = $withRole(UserRole::Customer)->count();
        $newCustomers = $withRole(UserRole::Customer)->where('created_at', '>=', $monthStart)->count();

        $activeFacilities = Facility::where('is_active', true)->count();
        $owners = $withRole(UserRole::FacilityOwner)->count();
        $staff = $withRole(UserRole::FacilityStaff)->count();

        // Bookings that took (or will take) a court: not expired holds or cancellations.
        $played = fn () => Booking::whereIn('status', [...BookingStatus::earning(), BookingStatus::NoShow->value]);
        $bookingsThisMonth = $played()->whereBetween('start_at', [$monthStart, now()->endOfMonth()])->count();
        $bookingsToday = $played()->whereDate('start_at', today())->count();

        $earning = fn () => Booking::whereIn('status', BookingStatus::earning());
        $revenue = (float) $earning()->whereBetween('start_at', [$monthStart, now()->endOfMonth()])->sum('total_amount');
        $revenueLastMonth = (float) $earning()->whereBetween('start_at', $lastMonth)->sum('total_amount');

        return [
            Stat::make('Customers', Number::format($customers))
                ->description("+{$newCustomers} this month")
                ->descriptionIcon(Heroicon::ArrowTrendingUp)
                ->color('success'),
            Stat::make('Active facilities', Number::format($activeFacilities))
                ->description("{$owners} owners · {$staff} staff")
                ->descriptionIcon(Heroicon::BuildingOffice2),
            Stat::make('Bookings this month', Number::format($bookingsThisMonth))
                ->description("{$bookingsToday} today")
                ->descriptionIcon(Heroicon::CalendarDays)
                ->color('info'),
            Stat::make('Revenue this month', Number::currency($revenue, 'PHP'))
                ->description('Last month '.Number::currency($revenueLastMonth, 'PHP'))
                ->descriptionIcon($revenue >= $revenueLastMonth ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
                ->color($revenue >= $revenueLastMonth ? 'success' : 'warning'),
        ];
    }
}
