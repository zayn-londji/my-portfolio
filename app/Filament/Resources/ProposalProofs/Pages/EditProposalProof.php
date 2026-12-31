<?php

namespace App\Filament\Resources\ProposalProofs\Pages;

use App\Filament\Resources\ProposalProofs\ProposalProofResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProposalProof extends EditRecord
{
    protected static string $resource = ProposalProofResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
