<?php

namespace App\Filament\Resources\Facilities\RelationManagers;

use App\Enums\StaffPermission;
use App\Models\FacilityStaff;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Read-only overview: the facility owner adds staff, sets their permissions
 * and resets their passwords in the app.
 */
class StaffRelationManager extends RelationManager
{
    protected static string $relationship = 'staff';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('user.name')
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'permissions']))
            ->columns([
                TextColumn::make('user.name')
                    ->label('Name')
                    ->searchable(),
                TextColumn::make('user.username')
                    ->label('Sign-in')
                    ->state(fn (FacilityStaff $record): ?string => $record->user?->username ?? $record->user?->email),
                TextColumn::make('position')
                    ->placeholder('-'),
                TextColumn::make('permissions.slug')
                    ->label('Permissions')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => StaffPermission::tryFrom($state)?->label() ?? $state),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ]);
    }
}
