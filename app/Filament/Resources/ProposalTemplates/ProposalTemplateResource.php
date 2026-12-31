<?php

namespace App\Filament\Resources\ProposalTemplates;

use App\Filament\Resources\ProposalTemplates\Pages\CreateProposalTemplate;
use App\Filament\Resources\ProposalTemplates\Pages\EditProposalTemplate;
use App\Filament\Resources\ProposalTemplates\Pages\ListProposalTemplates;
use App\Filament\Resources\ProposalTemplates\Schemas\ProposalTemplateForm;
use App\Filament\Resources\ProposalTemplates\Tables\ProposalTemplatesTable;
use App\Models\ProposalTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ProposalTemplateResource extends Resource
{
    protected static ?string $model = ProposalTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Propositions';

    protected static ?string $modelLabel = 'Template métier';

    protected static ?string $pluralModelLabel = 'Templates Métiers';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return ProposalTemplateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProposalTemplatesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProposalTemplates::route('/'),
            'create' => CreateProposalTemplate::route('/create'),
            'edit' => EditProposalTemplate::route('/{record}/edit'),
        ];
    }
}
