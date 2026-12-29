<?php

namespace App\Filament\Resources\ResumeShareLinks;

use App\Filament\Resources\ResumeShareLinks\Pages\ListResumeShareLinks;
use App\Filament\Resources\ResumeShareLinks\Pages\ViewResumeShareLink;
use App\Models\ResumeShareLink;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ResumeShareLinkResource extends Resource
{
    protected static ?string $model = ResumeShareLink::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static string|UnitEnum|null $navigationGroup = 'CV Studio';

    protected static ?string $modelLabel = 'Lien recruteur';

    protected static ?string $pluralModelLabel = 'Liens Recruteurs & Suivi';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_activity_at', 'desc')
            ->columns([
                TextColumn::make('label')
                    ->label('Lien')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ResumeShareLink $record): string => implode(' · ', array_filter([
                        $record->recipient_name,
                        $record->recipient_company,
                    ]))),

                TextColumn::make('resume.title')
                    ->label('CV lié')
                    ->searchable()
                    ->limit(34),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->state(fn (ResumeShareLink $record): string => $record->statusLabel())
                    ->color(fn (string $state): string => match ($state) {
                        'Actif' => 'success',
                        'Expiré' => 'warning',
                        default => 'danger',
                    }),

                TextColumn::make('views_count')
                    ->label('Vues CV')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('downloads_count')
                    ->label('PDF')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('site_visits_count')
                    ->label('Pages site')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('expires_at')
                    ->label('Expiration')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Aucune')
                    ->sortable(),

                TextColumn::make('last_activity_at')
                    ->label('Dernière activité')
                    ->since()
                    ->placeholder('Jamais')
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make()->label('Parcours'),

                Action::make('openLink')
                    ->label('Ouvrir')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (ResumeShareLink $record): string => $record->publicUrl(), shouldOpenInNewTab: true),

                Action::make('toggleActive')
                    ->label(fn (ResumeShareLink $record): string => $record->is_active ? 'Révoquer' : 'Réactiver')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color(fn (ResumeShareLink $record): string => $record->is_active ? 'warning' : 'success')
                    ->action(function (ResumeShareLink $record): void {
                        $record->forceFill(['is_active' => ! $record->is_active])->save();
                        Notification::make()
                            ->title($record->is_active ? 'Lien réactivé' : 'Lien révoqué')
                            ->success()
                            ->send();
                    }),

                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListResumeShareLinks::route('/'),
            'view' => ViewResumeShareLink::route('/{record}'),
        ];
    }
}
