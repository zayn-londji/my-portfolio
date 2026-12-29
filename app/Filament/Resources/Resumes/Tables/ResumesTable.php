<?php

namespace App\Filament\Resources\Resumes\Tables;

use App\Models\Resume;
use App\Services\Cv\CvSchemaService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ResumesTable
{
    public static function configure(Table $table): Table
    {
        $cvSchema = app(CvSchemaService::class);
        $templateOptions = collect($cvSchema->templates())
            ->mapWithKeys(fn (array $t, string $key): array => [$key => $t['name']])
            ->all();

        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Titre du CV')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Resume $record): string => $record->basics['headline'] ?? ''),

                TextColumn::make('user.name')
                    ->label('Propriétaire')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('template')
                    ->label('Template')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $cvSchema->templateMeta($state)['name'])
                    ->color('info'),

                TextColumn::make('locale')
                    ->label('Langue')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->color('gray'),

                IconColumn::make('is_master')
                    ->label('Maître')
                    ->boolean(),

                TextColumn::make('updated_at')
                    ->label('Modifié le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('mine')
                    ->label('Mes CV uniquement')
                    ->queries(
                        true: fn (Builder $query) => $query->where('user_id', auth()->id()),
                        false: fn (Builder $query) => $query->where('user_id', '!=', auth()->id()),
                        blank: fn (Builder $query) => $query,
                    ),

                SelectFilter::make('template')
                    ->label('Template')
                    ->options($templateOptions),

                SelectFilter::make('locale')
                    ->label('Langue')
                    ->options($cvSchema->locales()),

                TrashedFilter::make()->label('Corbeille'),
            ])
            ->recordActions([
                Action::make('openStudio')
                    ->label('Ouvrir le Studio')
                    ->icon(Heroicon::OutlinedPaintBrush)
                    ->color('primary')
                    ->url(fn (Resume $record): string => route('cv.studio', $record)),

                Action::make('exportPdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('gray')
                    ->url(fn (Resume $record): string => route('cv.export.pdf', $record), shouldOpenInNewTab: true),

                Action::make('exportDocx')
                    ->label('Word')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->color('gray')
                    ->url(fn (Resume $record): string => route('cv.export.docx', $record)),

                Action::make('exportJson')
                    ->label('JSON')
                    ->icon(Heroicon::OutlinedCodeBracket)
                    ->color('gray')
                    ->url(fn (Resume $record): string => route('cv.export.json', $record)),

                Action::make('duplicate')
                    ->label('Dupliquer')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->color('gray')
                    ->action(function (Resume $record): void {
                        $copy = $record->duplicateFor(auth()->user());
                        Notification::make()
                            ->title('CV dupliqué : '.$copy->title)
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
