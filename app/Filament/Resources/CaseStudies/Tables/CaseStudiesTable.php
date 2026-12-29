<?php

namespace App\Filament\Resources\CaseStudies\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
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

                TextColumn::make('published_at')
                    ->label('Publié le')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
