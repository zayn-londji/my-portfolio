<?php

namespace App\Filament\Resources\SeoNotFoundLogs;

use App\Filament\Resources\SeoNotFoundLogs\Pages\ListSeoNotFoundLogs;
use App\Models\Redirect;
use App\Models\SeoNotFoundLog;
use App\Services\SeoService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema;
use UnitEnum;

class SeoNotFoundLogResource extends Resource
{
    protected static ?string $model = SeoNotFoundLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $modelLabel = 'Erreur 404';

    protected static ?string $pluralModelLabel = 'Moniteur 404';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        if (! Schema::hasTable('seo_404_logs')) {
            return null;
        }

        $count = SeoNotFoundLog::query()->whereNull('redirected_to')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('hits', 'desc')
            ->columns([
                TextColumn::make('path')
                    ->label('URL introuvable')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->limit(55),

                TextColumn::make('hits')
                    ->label('Appels')
                    ->numeric()
                    ->badge()
                    ->color(fn (int $state): string => $state >= 10 ? 'danger' : ($state >= 3 ? 'warning' : 'gray'))
                    ->sortable(),

                TextColumn::make('redirected_to')
                    ->label('Redirigée vers')
                    ->placeholder('Non redirigée')
                    ->badge()
                    ->color(fn (?string $state): string => filled($state) ? 'success' : 'warning')
                    ->searchable(),

                TextColumn::make('referer')
                    ->label('Referer')
                    ->placeholder('—')
                    ->limit(40)
                    ->toggleable(),

                TextColumn::make('last_hit_at')
                    ->label('Dernière occurrence')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('redirected_to')
                    ->label('Statut')
                    ->placeholder('Toutes')
                    ->trueLabel('Redirigées automatiquement')
                    ->falseLabel('Non redirigées')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('redirected_to'),
                        false: fn ($query) => $query->whereNull('redirected_to'),
                    ),
            ])
            ->recordActions([
                Action::make('createRedirect')
                    ->label('Créer 301')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('primary')
                    ->form(function (SeoNotFoundLog $record): array {
                        $seo = app(SeoService::class);
                        $suggestedParent = $seo->logicalParentPath($record->path);
                        $defaultSelect = ($suggestedParent !== null && $seo->hasDestinationPageOption($suggestedParent))
                            ? $suggestedParent
                            : null;

                        return [
                            Select::make('status_code')
                                ->label('Code HTTP')
                                ->options([
                                    301 => '301 Permanente',
                                    302 => '302 Temporaire',
                                    410 => '410 Supprimée (Gone)',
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
                                ->default($defaultSelect)
                                ->visible(fn (Get $get): bool => (int) $get('status_code') !== 410)
                                ->live()
                                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('to_url', filled($state) ? $state : '')),

                            TextInput::make('to_url')
                                ->label('Destination (laisser vide = racine /)')
                                ->placeholder('/ (laisser vide pour la racine) ou https://...')
                                ->default($suggestedParent ?? '')
                                ->visible(fn (Get $get): bool => (int) $get('status_code') !== 410)
                                ->maxLength(255),
                        ];
                    })
                    ->action(function (SeoNotFoundLog $record, array $data): void {
                        $statusCode = (int) ($data['status_code'] ?? 301);
                        if ($statusCode === 410) {
                            $toUrl = null;
                        } else {
                            $rawTo = trim((string) ($data['to_url'] ?? ''));
                            if ($rawTo === '') {
                                $rawTo = trim((string) ($data['destination_page'] ?? ''));
                            }
                            $toUrl = $rawTo === '' ? '/' : $rawTo;
                        }

                        if ($statusCode !== 410 && ($toUrl === null || ! Redirect::isSafeDestination($toUrl))) {
                            Notification::make()
                                ->title('Destination invalide')
                                ->body('Utilisez un chemin interne (ex. /blog) ou une URL http(s) valide.')
                                ->danger()
                                ->send();

                            return;
                        }

                        if ($toUrl !== null && Redirect::wouldCreateLoop($record->path, $toUrl)) {
                            Notification::make()
                                ->title('Boucle détectée')
                                ->body('Cette redirection créerait une boucle infinie.')
                                ->danger()
                                ->send();

                            return;
                        }

                        Redirect::updateOrCreate(
                            ['from_path' => $record->path],
                            [
                                'to_url' => $toUrl,
                                'status_code' => $statusCode,
                                'is_active' => true,
                                'notes' => 'Créée depuis le Moniteur 404',
                            ]
                        );

                        $record->update([
                            'redirected_to' => $statusCode === 410 ? '410 Gone' : $toUrl,
                        ]);

                        Notification::make()
                            ->title('Redirection créée')
                            ->body("{$record->path} → ".($statusCode === 410 ? '410 Gone' : $toUrl))
                            ->success()
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSeoNotFoundLogs::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
