<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $verifiedAt = $data['email_verified_at'] ?? null;
        unset($data['email_verified_at']);

        $record = new (static::getModel())($data);

        if ($verifiedAt !== null) {
            $record->forceFill(['email_verified_at' => $verifiedAt]);
        }

        $record->save();

        return $record;
    }
}
