<?php

namespace App\Filament\Resources\Redirects\Schemas;

use App\Models\Redirect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Règle de redirection SEO')
                    ->columns(2)
                    ->schema([
                        TextInput::make('from_path')
                            ->label('Ancien chemin (source)')
                            ->placeholder('/ancien-article')
                            ->helperText('Ex. /portfolio ou /ancien-service. Normalisé automatiquement.')
                            ->required()
                            ->maxLength(500)
                            ->dehydrateStateUsing(fn (?string $state): string => Redirect::normalizePath((string) $state))
                            ->unique(ignoreRecord: true),

                        Select::make('status_code')
                            ->label('Code HTTP')
                            ->options([
                                301 => '301 — Permanente (recommandé SEO)',
                                302 => '302 — Temporaire',
                                410 => '410 — Supprimée définitivement (Gone)',
                            ])
                            ->default(301)
                            ->required()
                            ->live(),

                        TextInput::make('to_url')
                            ->label('URL de destination')
                            ->placeholder('/etudes-de-cas ou https://...')
                            ->helperText('Chemin relatif interne ou URL complète externe. Inutile pour un code 410.')
                            ->maxLength(500)
                            ->required(fn (Get $get): bool => (int) $get('status_code') !== 410)
                            ->visible(fn (Get $get): bool => (int) $get('status_code') !== 410)
                            ->rule(function (Get $get): \Closure {
                                return function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                    $from = Redirect::normalizePath((string) $get('from_path'));
                                    $to = trim((string) $value);
                                    if ($to !== '' && ! Redirect::isSafeDestination($to)) {
                                        $fail('Saisissez un chemin interne commençant par / ou une URL complète en http:// ou https://.');
                                        return;
                                    }
                                    if ($to !== '' && Redirect::wouldCreateLoop($from, $to)) {
                                        $fail('Cette destination créerait une boucle de redirection.');
                                    }
                                };
                            })
                            ->columnSpanFull(),

                        TextInput::make('notes')
                            ->label('Note interne (optionnel)')
                            ->placeholder('Ex. Refonte URL études de cas 2026')
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Règle active')
                            ->default(true),
                    ]),
            ]);
    }
}
