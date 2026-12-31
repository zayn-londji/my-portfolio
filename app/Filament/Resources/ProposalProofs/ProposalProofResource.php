<?php

namespace App\Filament\Resources\ProposalProofs;

use App\Filament\Resources\ProposalProofs\Pages\CreateProposalProof;
use App\Filament\Resources\ProposalProofs\Pages\EditProposalProof;
use App\Filament\Resources\ProposalProofs\Pages\ListProposalProofs;
use App\Filament\Resources\ProposalProofs\Schemas\ProposalProofForm;
use App\Filament\Resources\ProposalProofs\Tables\ProposalProofsTable;
use App\Models\ProposalProof;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ProposalProofResource extends Resource
{
    protected static ?string $model = ProposalProof::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Propositions';

    protected static ?string $modelLabel = 'Preuve';

    protected static ?string $pluralModelLabel = 'Preuves & Médias';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return ProposalProofForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProposalProofsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProposalProofs::route('/'),
            'create' => CreateProposalProof::route('/create'),
            'edit' => EditProposalProof::route('/{record}/edit'),
        ];
    }
}
