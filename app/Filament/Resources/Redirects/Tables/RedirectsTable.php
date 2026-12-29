<?php

namespace App\Filament\Resources\Redirects\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('hits', 'desc')
            ->columns([
                TextColumn::make('from_path')
                    ->label('Source')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('to_url')
                    ->label('Destination')
                    ->placeholder('— (410 Gone)')
                    ->limit(50)
                    ->searchable(),

                TextColumn::make('status_code')
                    ->label('Code')
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        301 => 'success',
                        302 => 'warning',
                        410 => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                ToggleColumn::make('is_active')
                    ->label('Active'),

                TextColumn::make('hits')
                    ->label('Appels')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('last_hit_at')
                    ->label('Dernier appel')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Jamais')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status_code')
                    ->label('Code HTTP')
                    ->options([
                        301 => '301 Permanente',
                        302 => '302 Temporaire',
                        410 => '410 Supprimée',
                    ]),
                TernaryFilter::make('is_active')->label('Active'),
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
