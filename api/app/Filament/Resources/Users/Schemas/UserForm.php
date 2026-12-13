<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Role;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(20),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->requiredWithout('username')
                            ->helperText('Customers and owners sign in with their email.'),
                        TextInput::make('username')
                            ->minLength(3)
                            ->maxLength(30)
                            ->regex('/^[a-z0-9._-]+$/')
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['regex' => 'Use only lowercase letters, numbers, dots, dashes and underscores.'])
                            ->helperText('Staff accounts created by an owner sign in with a username instead of an email.'),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit'
                                ? 'Leave empty to keep the current password. Setting one signs the person out of the app.'
                                : null),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->inline(false)
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                            ->helperText('Inactive accounts cannot sign in, and are signed out of the app.'),
                    ]),
                Section::make('Roles')
                    ->schema([
                        CheckboxList::make('roles')
                            ->hiddenLabel()
                            ->relationship('roles', 'name')
                            ->descriptions(fn (): array => Role::pluck('description', 'id')->all())
                            ->required()
                            ->columns(2)
                            ->helperText('Facility staff is added and removed automatically when an owner adds someone to a facility; change it here only to fix mistakes.'),
                    ]),
            ]);
    }
}
