<?php

namespace App\Filament\Resources\Bookings\Tables;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'facility', 'court']))
            ->defaultSort('start_at', 'desc')
            ->columns([
                TextColumn::make('booking_number')
                    ->label('Booking')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('start_at')
                    ->label('When')
                    ->dateTime('M j, Y g:i A')
                    ->description(fn (Booking $record): string => 'until '.$record->end_at->format('g:i A'))
                    ->sortable(),
                TextColumn::make('facility.name')
                    ->label('Facility')
                    ->searchable()
                    ->description(fn (Booking $record): ?string => $record->court?->name),
                TextColumn::make('customer')
                    ->label('Customer')
                    ->state(fn (Booking $record): string => $record->user?->name ?? ($record->guest_name ? "{$record->guest_name} (walk-in)" : '-'))
                    ->searchable(query: fn (Builder $query, string $search) => $query
                        ->where('guest_name', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money(fn (Booking $record): string => $record->currency ?? 'PHP')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (BookingStatus $state): string => $state->label())
                    ->color(fn (BookingStatus $state): string => self::statusColor($state)),
                TextColumn::make('created_at')
                    ->label('Booked')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(BookingStatus::cases())->mapWithKeys(fn (BookingStatus $status) => [$status->value => $status->label()])->all())
                    ->multiple(),
                SelectFilter::make('facility')
                    ->relationship('facility', 'name')
                    ->searchable()
                    ->preload(),
                Filter::make('start_at')
                    ->label('Date')
                    ->schema([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('start_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, string $date) => $q->whereDate('start_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function statusColor(BookingStatus $status): string
    {
        return match ($status) {
            BookingStatus::Pending => 'warning',
            BookingStatus::Confirmed => 'info',
            BookingStatus::CheckedIn, BookingStatus::Completed => 'success',
            BookingStatus::Cancelled, BookingStatus::NoShow => 'danger',
            BookingStatus::Expired => 'gray',
        };
    }
}
