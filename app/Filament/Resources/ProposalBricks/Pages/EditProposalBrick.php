<?php

namespace App\Filament\Resources\ProposalBricks\Pages;

use App\Filament\Resources\ProposalBricks\ProposalBrickResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProposalBrick extends EditRecord
{
    protected static string $resource = ProposalBrickResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
