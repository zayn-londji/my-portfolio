<?php

namespace App\Filament\Resources\ProposalBricks;

use App\Filament\Resources\ProposalBricks\Pages\CreateProposalBrick;
use App\Filament\Resources\ProposalBricks\Pages\EditProposalBrick;
use App\Filament\Resources\ProposalBricks\Pages\ListProposalBricks;
use App\Filament\Resources\ProposalBricks\Schemas\ProposalBrickForm;
use App\Filament\Resources\ProposalBricks\Tables\ProposalBricksTable;
use App\Models\ProposalBrick;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ProposalBrickResource extends Resource
{
    protected static ?string $model = ProposalBrick::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|UnitEnum|null $navigationGroup = 'Propositions';

    protected static ?string $modelLabel = 'Brique d’offre';

    protected static ?string $pluralModelLabel = 'Briques d’Offres';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return ProposalBrickForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProposalBricksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProposalBricks::route('/'),
            'create' => CreateProposalBrick::route('/create'),
            'edit' => EditProposalBrick::route('/{record}/edit'),
        ];
    }
}
