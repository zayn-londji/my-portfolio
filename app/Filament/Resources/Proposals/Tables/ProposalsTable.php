<?php

namespace App\Filament\Resources\Proposals\Tables;

use App\Models\Proposal;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProposalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('client_name')
                    ->label('Client')
                    ->searchable(['client_name', 'company_name', 'title'])
                    ->sortable()
                    ->formatStateUsing(fn (Proposal $record): string => $record->displayClientLabel())
                    ->description(fn (Proposal $record): string => (string) str($record->title)->limit(52)),

                TextColumn::make('sector')
                    ->label('Secteur')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Proposal::STATUSES[$state] ?? $state)
                    ->color(fn (Proposal $record): string => $record->statusColor())
                    ->sortable(),

                TextColumn::make('share_url')
                    ->label('Lien privé')
                    ->state(fn (Proposal $record): string => $record->publicUrl())
                    ->formatStateUsing(fn (Proposal $record): string => '/proposition/'.$record->slug)
                    ->copyable()
                    ->copyMessage('Lien privé copié dans le presse-papiers')
                    ->limit(28),

                TextColumn::make('views_count')
                    ->label('Vues')
                    ->numeric()
                    ->sortable()
                    ->description(fn (Proposal $record): string => $record->unique_views_count.' unique(s)'),

                TextColumn::make('responses_count')
                    ->label('Cadrage')
                    ->counts('responses')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'gray')
                    ->sortable(),

                TextColumn::make('last_opened_at')
                    ->label('Dernière ouverture')
                    ->since()
                    ->placeholder('Jamais')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options(Proposal::STATUSES),

                SelectFilter::make('sector')
                    ->label('Secteur')
                    ->options(fn (): array => Proposal::query()
                        ->whereNotNull('sector')
                        ->where('sector', '!=', '')
                        ->distinct()
                        ->pluck('sector', 'sector')
                        ->all()),

                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('preview')
                    ->label('Aperçu')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->url(fn (Proposal $record): string => $record->previewUrl(), shouldOpenInNewTab: true),

                Action::make('pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('gray')
                    ->url(fn (Proposal $record): string => $record->adminPdfUrl(), shouldOpenInNewTab: true),

                Action::make('duplicate')
                    ->label('Dupliquer')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->color('info')
                    ->action(function (Proposal $record): void {
                        $copy = $record->cloneForNewClient();
                        Notification::make()
                            ->title('Proposition dupliquée')
                            ->body('Nouveau brouillon créé pour '.$copy->client_name.'.')
                            ->success()
                            ->send();
                    }),

                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
