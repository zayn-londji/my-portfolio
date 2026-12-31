<?php

namespace App\Filament\Resources\Proposals\Pages;

use App\Filament\Resources\Proposals\ProposalResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateProposal extends CreateRecord
{
    protected static string $resource = ProposalResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $rawState = $this->form->getRawState();
        $newCode = trim((string) ($rawState['new_access_code'] ?? ''));
        if ($newCode !== '') {
            $data['access_code_hash'] = Hash::make($newCode);
        }

        $data['user_id'] = auth()->id();

        return $data;
    }
}
