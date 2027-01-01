<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $hasVerifiedField = array_key_exists('email_verified_at', $data);
        $verifiedAt = $data['email_verified_at'] ?? null;
        unset($data['email_verified_at']);

        $record->fill($data);

        if ($hasVerifiedField) {
            $record->forceFill(['email_verified_at' => $verifiedAt]);
        }

        $record->save();

        return $record;
    }
}
