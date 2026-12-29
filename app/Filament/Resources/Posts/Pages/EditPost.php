<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewPost')
                ->label('Voir l’article')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => route('blog.show', $this->record), shouldOpenInNewTab: true)
                ->visible(fn (): bool => $this->record->status === 'published' && $this->record->published_at !== null && $this->record->published_at->lte(now())),
            DeleteAction::make(),
        ];
    }
}
