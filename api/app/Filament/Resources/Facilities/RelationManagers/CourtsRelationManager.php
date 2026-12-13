<?php

namespace App\Filament\Resources\Facilities\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Read-only overview: owners and staff manage courts, prices and schedules
 * in the app, where the booking rules are enforced.
 */
class CourtsRelationManager extends RelationManager
{
    protected static string $relationship = 'courts';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn ($query) => $query->with('sport')->withCount('bookings'))
            ->defaultSort('court_number')
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Photo')
                    ->disk('public')
                    ->square(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('sport.name')
                    ->label('Sport')
                    ->badge(),
                TextColumn::make('bookings_count')
                    ->label('Bookings')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ]);
    }
}
