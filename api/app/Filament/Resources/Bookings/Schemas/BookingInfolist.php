<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\Tables\BookingsTable;
use App\Models\Booking;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Booking')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('booking_number')
                            ->copyable(),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (BookingStatus $state): string => $state->label())
                            ->color(fn (BookingStatus $state): string => BookingsTable::statusColor($state)),
                        TextEntry::make('created_at')
                            ->label('Booked on')
                            ->dateTime(),
                        TextEntry::make('facility.name')
                            ->label('Facility'),
                        TextEntry::make('court.name')
                            ->label('Court'),
                        TextEntry::make('start_at')
                            ->label('Time')
                            ->formatStateUsing(fn (Booking $record): string => $record->start_at->format('D, M j, Y g:i A').' – '.$record->end_at->format('g:i A')),
                    ]),
                Section::make('Customer')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('user.name')
                            ->label('Account')
                            ->placeholder('Walk-in (no account)'),
                        TextEntry::make('guest_name')
                            ->label('Guest name')
                            ->placeholder('-'),
                        TextEntry::make('guest_phone')
                            ->label('Guest phone')
                            ->placeholder('-'),
                        TextEntry::make('bookedBy.name')
                            ->label('Booked by')
                            ->placeholder('The customer'),
                        TextEntry::make('notes')
                            ->placeholder('-')
                            ->columnSpan(2),
                    ]),
                Section::make('Payment')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('subtotal')
                            ->money(fn (Booking $record): string => $record->currency ?? 'PHP'),
                        TextEntry::make('discount')
                            ->money(fn (Booking $record): string => $record->currency ?? 'PHP'),
                        TextEntry::make('total_amount')
                            ->label('Total')
                            ->money(fn (Booking $record): string => $record->currency ?? 'PHP')
                            ->weight('bold'),
                    ]),
                Section::make('Cancellation')
                    ->columns(3)
                    ->visible(fn (Booking $record): bool => $record->cancelled_at !== null)
                    ->schema([
                        TextEntry::make('cancelled_at')
                            ->dateTime(),
                        TextEntry::make('refund_percentage')
                            ->label('Refund')
                            ->suffix('%')
                            ->placeholder('-'),
                        TextEntry::make('cancellation_reason')
                            ->label('Reason')
                            ->placeholder('-'),
                    ]),
            ]);
    }
}
