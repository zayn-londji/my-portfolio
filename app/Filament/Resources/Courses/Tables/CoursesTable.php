<?php

namespace App\Filament\Resources\Courses\Tables;

use App\Models\Course;
use App\Services\ContentSeoAnalyzer;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Formation')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Course $record): string => (string) $record->duration_label),

                TextColumn::make('level')
                    ->label('Niveau')
                    ->badge(),

                TextColumn::make('price_cents')
                    ->label('Prix EUR')
                    ->formatStateUsing(fn (Course $record): string => $record->formattedPrice())
                    ->sortable(),

                TextColumn::make('price_xaf')
                    ->label('Prix XAF')
                    ->formatStateUsing(fn (Course $record): string => $record->formattedPriceXaf())
                    ->sortable(),

                TextColumn::make('lessons_count')
                    ->label('Leçons')
                    ->counts('lessons')
                    ->badge()
                    ->color('info'),

                IconColumn::make('is_published')
                    ->label('Publiée')
                    ->boolean(),

                IconColumn::make('is_featured')
                    ->label('Une')
                    ->boolean(),

                TextColumn::make('robots_noindex')
                    ->label('Indexation')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Noindex' : 'Index')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),

                TextColumn::make('seo_score')
                    ->label('Score SEO')
                    ->badge()
                    ->state(fn (Course $record): int => app(ContentSeoAnalyzer::class)->analyzeCourse($record)['score'])
                    ->formatStateUsing(fn (int $state): string => $state.'%')
                    ->color(fn (int $state): string => match (true) {
                        $state >= 80 => 'success',
                        $state >= 60 => 'info',
                        $state >= 40 => 'warning',
                        default => 'danger',
                    }),

                TextColumn::make('seo_links')
                    ->label('Liens int/ext')
                    ->badge()
                    ->state(function (Course $record): string {
                        $m = app(ContentSeoAnalyzer::class)->analyzeCourse($record)['metrics'];

                        return $m['internal_count'].' int · '.$m['external_count'].' ext';
                    })
                    ->color(fn (Course $record): string => app(ContentSeoAnalyzer::class)->analyzeCourse($record)['metrics']['internal_count'] >= 1 ? 'success' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('is_published')->label('Publiée'),
                TernaryFilter::make('is_featured')->label('Mise en avant'),
                TrashedFilter::make()->label('Corbeille'),
            ])
            ->recordActions([
                EditAction::make(),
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
