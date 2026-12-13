<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('email')
                            ->label('Email address')
                            ->placeholder('-'),
                        TextEntry::make('username')
                            ->placeholder('-'),
                        TextEntry::make('phone')
                            ->placeholder('-'),
                        TextEntry::make('roles.name')
                            ->label('Roles')
                            ->badge(),
                        IconEntry::make('is_active')
                            ->label('Active')
                            ->boolean(),
                        TextEntry::make('createdBy.name')
                            ->label('Created by')
                            ->placeholder('Self-registered'),
                        TextEntry::make('created_at')
                            ->label('Joined')
                            ->dateTime(),
                        TextEntry::make('deleted_at')
                            ->dateTime()
                            ->visible(fn (User $record): bool => $record->trashed()),
                    ]),
                Section::make('Activity')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('owned_facilities_count')
                            ->label('Facilities owned')
                            ->state(fn (User $record): int => $record->ownedFacilities()->count()),
                        TextEntry::make('staff_at')
                            ->label('Staff at')
                            ->state(fn (User $record): array => $record->facilityStaff()->with('facility')->get()->pluck('facility.name')->filter()->all())
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('bookings_count')
                            ->label('Bookings made')
                            ->state(fn (User $record): int => $record->bookings()->count()),
                    ]),
            ]);
    }
}
