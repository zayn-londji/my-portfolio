<?php

namespace App\Filament\Resources\ProposalBricks\Pages;

use App\Filament\Resources\ProposalBricks\ProposalBrickResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProposalBricks extends ListRecords
{
    protected static string $resource = ProposalBrickResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
