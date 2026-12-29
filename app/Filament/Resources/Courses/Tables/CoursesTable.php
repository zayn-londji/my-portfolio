<?php

namespace App\Filament\Resources\Courses\Tables;

use App\Models\Course;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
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
            ])
            ->filters([
                TernaryFilter::make('is_published')->label('Publiée'),
                TernaryFilter::make('is_featured')->label('Mise en avant'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
