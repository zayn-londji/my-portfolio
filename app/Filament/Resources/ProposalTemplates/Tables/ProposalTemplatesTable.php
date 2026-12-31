<?php

namespace App\Filament\Resources\ProposalTemplates\Tables;

use App\Models\ProposalTemplate;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProposalTemplatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Modèle métier')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ProposalTemplate $record): string => $record->sector_label),

                TextColumn::make('bricks_count')
                    ->label('Briques')
                    ->badge()
                    ->state(fn (ProposalTemplate $record): int => count((array) ($record->default_brick_ids ?? []))),

                TextColumn::make('proposals_count')
                    ->label('Propositions créées')
                    ->counts('proposals')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Actif')
                    ->boolean(),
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
