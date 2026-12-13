<?php

namespace App\Filament\Resources\Facilities\Schemas;

use App\Enums\BookingStatus;
use App\Models\Facility;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FacilityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Facility')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('owner.name')
                            ->label('Owner'),
                        IconEntry::make('is_active')
                            ->label('Active')
                            ->boolean(),
                        TextEntry::make('address')
                            ->columnSpan(2),
                        TextEntry::make('city'),
                        TextEntry::make('phone')
                            ->placeholder('-'),
                        TextEntry::make('email')
                            ->placeholder('-'),
                        TextEntry::make('amenities.name')
                            ->label('Amenities')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('description')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
                Section::make('Activity')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('upcoming_bookings')
                            ->label('Upcoming bookings')
                            ->state(fn (Facility $record): int => $record->bookings()
                                ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
                                ->where('start_at', '>=', now())
                                ->count()),
                        TextEntry::make('bookings_this_month')
                            ->label('Bookings this month')
                            ->state(fn (Facility $record): int => $record->bookings()
                                ->whereBetween('start_at', [now()->startOfMonth(), now()->endOfMonth()])
                                ->count()),
                        TextEntry::make('revenue_this_month')
                            ->label('Revenue this month')
                            ->state(fn (Facility $record): float => (float) $record->bookings()
                                ->whereIn('status', BookingStatus::earning())
                                ->whereBetween('start_at', [now()->startOfMonth(), now()->endOfMonth()])
                                ->sum('total_amount'))
                            ->money('PHP'),
                    ]),
            ]);
    }
}
