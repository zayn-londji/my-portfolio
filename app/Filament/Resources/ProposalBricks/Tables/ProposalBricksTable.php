<?php

namespace App\Filament\Resources\ProposalBricks\Tables;

use App\Models\ProposalBrick;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProposalBricksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label('Brique d’offre')
                    ->searchable()
                    ->sortable()
                    ->limit(55)
                    ->description(fn (ProposalBrick $record): string => (string) ($record->typical_duration ?: '')),

                TextColumn::make('category')
                    ->label('Catégorie')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ProposalBrick::CATEGORIES[$state] ?? $state),

                TextColumn::make('indicative_price_xaf')
                    ->label('Repère FCFA')
                    ->formatStateUsing(fn (?int $state): string => $state ? number_format($state, 0, ',', ' ').' FCFA' : '—')
                    ->sortable(),

                TextColumn::make('indicative_price_eur')
                    ->label('Repère EUR')
                    ->formatStateUsing(fn (?int $state): string => $state ? number_format($state, 0, ',', ' ').' €' : '—')
                    ->sortable(),

                TextColumn::make('questions_count')
                    ->label('Questions')
                    ->badge()
                    ->color('gray')
                    ->state(fn (ProposalBrick $record): int => count((array) ($record->default_questions ?? []))),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Catégorie')
                    ->options(ProposalBrick::CATEGORIES),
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
