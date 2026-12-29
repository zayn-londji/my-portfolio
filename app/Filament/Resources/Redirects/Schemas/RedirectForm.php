<?php

namespace App\Filament\Resources\Redirects\Schemas;

use App\Models\Redirect;
use App\Services\SeoService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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

                        Select::make('destination_page')
                            ->label('Choisir une page du site (recherche)')
                            ->placeholder('Rechercher par titre, client ou URL… (laisser vide = Accueil /)')
                            ->options(fn (): array => app(SeoService::class)->destinationPageOptions())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->dehydrated(false)
                            ->live()
                            ->visible(fn (Get $get): bool => (int) $get('status_code') !== 410)
                            ->afterStateHydrated(function (Select $component, Get $get): void {
                                $current = trim((string) $get('to_url'));
                                if ($current !== '' && app(SeoService::class)->hasDestinationPageOption($current)) {
                                    $component->state($current);
                                }
                            })
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('to_url', filled($state) ? $state : ''))
                            ->helperText('Sélectionnez une page pour remplir automatiquement l’URL ci-dessous, ou laissez vide pour rediriger vers la racine (/).')
                            ->columnSpanFull(),

                        TextInput::make('to_url')
                            ->label('URL de destination (laisser vide = racine /)')
                            ->placeholder('/ (racine par défaut) ou https://...')
                            ->helperText('Rempli automatiquement par le sélecteur ci-dessus. Laissez vide pour rediriger vers /, ou saisissez une URL externe http(s)://.')
                            ->maxLength(500)
                            ->visible(fn (Get $get): bool => (int) $get('status_code') !== 410)
                            ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => (int) $get('status_code') === 410 ? null : (trim((string) $state) === '' ? '/' : trim((string) $state)))
                            ->rule(function (Get $get): \Closure {
                                return function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                    $from = Redirect::normalizePath((string) $get('from_path'));
                                    $to = trim((string) $value) === '' ? '/' : trim((string) $value);
                                    if (! Redirect::isSafeDestination($to)) {
                                        $fail('Saisissez un chemin interne commençant par / ou une URL complète en http:// ou https://.');

                                        return;
                                    }
                                    if (Redirect::wouldCreateLoop($from, $to)) {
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
