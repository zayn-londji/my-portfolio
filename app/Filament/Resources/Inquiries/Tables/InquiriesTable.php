<?php

namespace App\Filament\Resources\Inquiries\Tables;

use App\Models\Inquiry;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Prospect')
                    ->searchable()
                    ->description(fn (Inquiry $record): string => $record->email),

                TextColumn::make('organization')
                    ->label('Organisation')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('service_pillar')
                    ->label('Besoin')
                    ->badge()
                    ->placeholder('—'),

                TextColumn::make('budget_range')
                    ->label('Budget')
                    ->placeholder('—'),

                SelectColumn::make('status')
                    ->label('Statut')
                    ->options([
                        'new' => 'Nouveau',
                        'contacted' => 'Contacté',
                        'qualified' => 'Qualifié',
                        'closed' => 'Clôturé',
                    ]),

                TextColumn::make('created_at')
                    ->label('Reçu le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'new' => 'Nouveau',
                        'contacted' => 'Contacté',
                        'qualified' => 'Qualifié',
                        'closed' => 'Clôturé',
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
