<?php

namespace App\Filament\Resources\ProposalProofs\Tables;

use App\Models\ProposalProof;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProposalProofsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')
                    ->label('Aperçu')
                    ->disk('public')
                    ->square()
                    ->defaultImageUrl(asset('images/brand/og-default.png')),

                TextColumn::make('title')
                    ->label('Preuve')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->description(fn (ProposalProof $record): string => (string) ($record->result_label ?: '')),

                TextColumn::make('category')
                    ->label('Catégorie')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ProposalProof::CATEGORIES[$state] ?? $state),

                TextColumn::make('media_type')
                    ->label('Média')
                    ->badge()
                    ->color('gray')
                    ->state(function (ProposalProof $record): string {
                        $types = [];
                        if (filled($record->image)) {
                            $types[] = 'Image';
                        }
                        if ($record->hasVideo()) {
                            $types[] = 'Vidéo';
                        }

                        return $types !== [] ? implode(' + ', $types) : 'Lien/Texte';
                    }),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Catégorie')
                    ->options(ProposalProof::CATEGORIES),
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
