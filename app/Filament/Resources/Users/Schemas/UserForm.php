<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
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

                        DateTimePicker::make('email_verified_at')
                            ->label('Email vérifié le')
                            ->nullable()
                            ->helperText('Rempli automatiquement dès confirmation email ou connexion Google.'),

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
                            ->label('Accès au Back-Office Admin')
                            ->helperText('Réservé uniquement aux administrateurs de la plateforme.')
                            ->default(false),
                    ]),

                Section::make('Studio CV (Espace Membre)')
                    ->columns(3)
                    ->description('Activez l’outil privé de création et d’export de CV dans l’espace membre de cet utilisateur.')
                    ->schema([
                        Toggle::make('cv_studio_enabled')
                            ->label('Activer le Studio CV')
                            ->helperText('Affiche « Mon Studio CV » dans son espace membre.')
                            ->default(false),

                        TextInput::make('cv_studio_max_resumes')
                            ->label('Quota max de CV')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(100)
                            ->nullable()
                            ->default(fn () => (int) config('cv.default_member_max_resumes', 5))
                            ->helperText('Laissez vide pour un nombre illimité.'),

                        DateTimePicker::make('cv_studio_expires_at')
                            ->label('Valable jusqu’au')
                            ->nullable()
                            ->helperText('Laissez vide pour un accès permanent.'),
                    ]),
            ]);
    }
}
