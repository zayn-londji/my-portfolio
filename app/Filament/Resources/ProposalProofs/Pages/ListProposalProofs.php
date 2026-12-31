<?php

namespace App\Filament\Resources\ProposalProofs\Pages;

use App\Filament\Resources\ProposalProofs\ProposalProofResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProposalProofs extends ListRecords
{
    protected static string $resource = ProposalProofResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nouvelle preuve'),
        ];
    }
}
