<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('country')
                    ->label('Pays')
                    ->placeholder('—'),

                TextColumn::make('accesses_count')
                    ->label('Accès')
                    ->counts('accesses')
                    ->badge()
                    ->color('success'),

                TextColumn::make('orders_count')
                    ->label('Commandes')
                    ->counts('orders')
                    ->badge()
                    ->color('info'),

                TextColumn::make('resumes_count')
                    ->label('CV')
                    ->counts('resumes')
                    ->badge()
                    ->color('primary'),

                ToggleColumn::make('cv_studio_enabled')
                    ->label('Studio CV'),

                IconColumn::make('email_verified_at')
                    ->label('Vérifié')
                    ->boolean()
                    ->state(fn ($record): bool => filled($record->email_verified_at)),

                IconColumn::make('google_id')
                    ->label('Google')
                    ->boolean()
                    ->state(fn ($record): bool => filled($record->google_id)),

                IconColumn::make('is_admin')
                    ->label('Admin')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Inscrit le')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_admin')->label('Administrateur'),
                TernaryFilter::make('cv_studio_enabled')->label('Accès Studio CV'),
                TernaryFilter::make('email_verified_at')
                    ->label('Email vérifié')
                    ->nullable(),
                TernaryFilter::make('google_id')
                    ->label('Lié à Google')
                    ->nullable(),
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
