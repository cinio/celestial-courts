<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            // Soft delete only (users have bookings and history), and never yourself.
            DeleteAction::make()
                ->hidden(fn (User $record): bool => $record->is(auth()->user())),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (array_key_exists('username', $data)) {
            $data['username'] = filled($data['username']) ? mb_strtolower(trim($data['username'])) : null;
        }

        return $data;
    }

    /**
     * @param  User  $record
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // is_active is not mass assignable on User (the API never sets it from input).
        $record->fill(collect($data)->except('is_active')->all());

        if (array_key_exists('is_active', $data)) {
            $record->forceFill(['is_active' => $data['is_active']]);
        }

        $passwordChanged = $record->isDirty('password');
        $record->save();

        // A new password set by an admin signs the person out of the app.
        if ($passwordChanged) {
            $record->tokens()->delete();
        }

        return $record;
    }
}
