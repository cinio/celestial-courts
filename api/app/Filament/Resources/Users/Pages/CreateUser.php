<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['username'] = filled($data['username'] ?? null) ? mb_strtolower(trim($data['username'])) : null;

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        // is_active is not mass assignable on User (the API never sets it from input).
        $user = new User(collect($data)->except('is_active')->all());
        $user->forceFill(['is_active' => $data['is_active'] ?? true])->save();

        return $user;
    }
}
