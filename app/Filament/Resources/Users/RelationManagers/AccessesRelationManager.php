<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Models\Course;
use App\Models\Post;
use App\Models\UserAccess;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AccessesRelationManager extends RelationManager
{
    protected static string $relationship = 'accesses';

    protected static ?string $title = 'Accès débloqués (Formations & Dossiers)';

    protected static ?string $modelLabel = 'Accès';

    protected static ?string $pluralModelLabel = 'Accès';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('accessable_type')
                    ->label('Type de contenu')
                    ->options([
                        'course' => 'Formation',
                        'post' => 'Dossier Premium',
                    ])
                    ->default('course')
                    ->live()
                    ->required(),

                Select::make('accessable_id')
                    ->label('Produit à débloquer')
                    ->options(function (Get $get): array {
                        return match ($get('accessable_type')) {
                            'post' => Post::query()->where('is_premium', true)->pluck('title', 'id')->all(),
                            default => Course::query()->pluck('title', 'id')->all(),
                        };
                    })
                    ->searchable()
                    ->required(),

                Select::make('source')
                    ->label('Origine')
                    ->options([
                        'manual' => 'Attribution manuelle',
                        'gift' => 'Offert / Partenaire',
                        'order' => 'Commande payée',
                    ])
                    ->default('manual')
                    ->required(),

                DateTimePicker::make('granted_at')
                    ->label('Accordé le')
                    ->default(now())
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('accessable_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'course' ? 'Formation' : 'Dossier Premium'),

                TextColumn::make('accessable_id')
                    ->label('Contenu')
                    ->formatStateUsing(fn (UserAccess $record): string => $record->productTitle()),

                TextColumn::make('source')
                    ->label('Origine')
                    ->badge()
                    ->color('info'),

                TextColumn::make('granted_at')
                    ->label('Accordé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()->label('Accorder un accès'),
            ])
            ->recordActions([
                DeleteAction::make()->label('Révoquer'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
