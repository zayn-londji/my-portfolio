<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    protected static ?string $title = 'Avis des apprenants';

    protected static ?string $modelLabel = 'Avis';

    protected static ?string $pluralModelLabel = 'Avis';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('rating')
                    ->label('Note')
                    ->options([
                        5 => '★★★★★ (5/5)',
                        4 => '★★★★☆ (4/5)',
                        3 => '★★★☆☆ (3/5)',
                        2 => '★★☆☆☆ (2/5)',
                        1 => '★☆☆☆☆ (1/5)',
                    ])
                    ->required(),

                Textarea::make('comment')
                    ->label('Commentaire')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),

                Toggle::make('is_approved')
                    ->label('Approuvé (visible sur le site)')
                    ->default(true),

                Toggle::make('is_featured')
                    ->label('Mis en avant')
                    ->default(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Membre')
                    ->searchable()
                    ->description(fn ($record): string => (string) $record->user?->email),

                TextColumn::make('rating')
                    ->label('Note')
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state).' ('.$state.'/5)'),

                TextColumn::make('comment')
                    ->label('Avis')
                    ->limit(70)
                    ->wrap(),

                ToggleColumn::make('is_approved')
                    ->label('Approuvé'),

                ToggleColumn::make('is_featured')
                    ->label('Une'),

                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y')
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
