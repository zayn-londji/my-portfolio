<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Models\Post;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Article')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->description(fn (Post $record): string => $record->focus_keyword ? 'Mot-clé : '.$record->focus_keyword : ''),

                TextColumn::make('category')
                    ->label('Catégorie')
                    ->badge(),

                IconColumn::make('is_featured')
                    ->label('Une')
                    ->boolean(),

                IconColumn::make('is_premium')
                    ->label('Premium')
                    ->boolean(),

                TextColumn::make('price_cents')
                    ->label('EUR')
                    ->formatStateUsing(fn (Post $record): string => $record->is_premium ? $record->formattedPrice() : '—'),

                TextColumn::make('price_xaf')
                    ->label('XAF')
                    ->formatStateUsing(fn (Post $record): string => $record->is_premium ? $record->formattedPriceXaf() : '—'),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'published' ? 'success' : 'gray'),

                TextColumn::make('robots_noindex')
                    ->label('Indexation')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Noindex' : 'Index')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),

                TextColumn::make('published_at')
                    ->label('Publié le')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_premium')->label('Dossier Premium'),
                TernaryFilter::make('is_featured')->label('À la une'),
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'published' => 'Publié',
                        'draft' => 'Brouillon',
                    ]),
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
