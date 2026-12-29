<?php

namespace App\Filament\Resources\CaseStudies\Tables;

use App\Models\CaseStudy;
use App\Services\ContentSeoAnalyzer;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CaseStudiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('client_name')
                    ->label('Client')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Titre')
                    ->limit(50)
                    ->searchable(),

                TextColumn::make('category')
                    ->label('Catégorie')
                    ->badge(),

                ToggleColumn::make('show_on_home')
                    ->label('Accueil'),

                ToggleColumn::make('is_featured')
                    ->label('Vedette'),

                ToggleColumn::make('is_hero_featured')
                    ->label('Hero'),

                TextColumn::make('robots_noindex')
                    ->label('Indexation')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Noindex' : 'Index')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),

                TextColumn::make('seo_score')
                    ->label('Score SEO')
                    ->badge()
                    ->state(fn (CaseStudy $record): int => app(ContentSeoAnalyzer::class)->analyzeCaseStudy($record)['score'])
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
                    ->state(function (CaseStudy $record): string {
                        $m = app(ContentSeoAnalyzer::class)->analyzeCaseStudy($record)['metrics'];

                        return $m['internal_count'].' int · '.$m['external_count'].' ext';
                    })
                    ->color(fn (CaseStudy $record): string => app(ContentSeoAnalyzer::class)->analyzeCaseStudy($record)['metrics']['internal_count'] >= 1 ? 'success' : 'gray'),

                TextColumn::make('published_at')
                    ->label('Publié le')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([TrashedFilter::make()->label('Corbeille')])
            ->recordActions([
                EditAction::make(),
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
