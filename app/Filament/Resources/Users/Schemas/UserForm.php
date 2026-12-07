<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profil & Identifiants')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nom complet')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Adresse email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label('Téléphone / WhatsApp')
                            ->tel()
                            ->maxLength(40),

                        TextInput::make('country')
                            ->label('Pays')
                            ->maxLength(80),

                        TextInput::make('password')
                            ->label('Mot de passe')
                            ->password()
                            ->revealable()
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText('Laissez vide en édition pour conserver le mot de passe actuel.'),
                    ]),

                Section::make('Rôle & Permissions')
                    ->columns(2)
                    ->schema([
                        Select::make('role')
                            ->label('Rôle')
                            ->options([
                                'member' => 'Membre / Client',
                                'admin' => 'Administrateur',
                            ])
                            ->default('member')
                            ->required(),

                        Toggle::make('is_admin')
                            ->label('Accès au Back-Office (/admin)')
                            ->helperText('Réservé uniquement aux administrateurs de la plateforme.')
                            ->default(false),
                    ]),
            ]);
    }
}
