<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Tables\BookingsTable;
use App\Models\Booking;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * The most recently made bookings, newest first.
 */
class LatestBookings extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Latest bookings';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Booking::query()->with(['user', 'facility', 'court'])->latest())
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10])
            ->recordUrl(fn (Booking $record): string => BookingResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('booking_number')
                    ->label('Booking'),
                TextColumn::make('facility.name')
                    ->label('Facility')
                    ->description(fn (Booking $record): ?string => $record->court?->name),
                TextColumn::make('customer')
                    ->label('Customer')
                    ->state(fn (Booking $record): string => $record->user?->name ?? $record->guest_name ?? '-'),
                TextColumn::make('start_at')
                    ->label('Play date')
                    ->dateTime('M j, g:i A'),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money(fn (Booking $record): string => $record->currency ?? 'PHP'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (BookingStatus $state): string => $state->label())
                    ->color(fn (BookingStatus $state): string => BookingsTable::statusColor($state)),
                TextColumn::make('created_at')
                    ->label('Booked')
                    ->since(),
            ]);
    }
}
