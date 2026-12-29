<?php

namespace App\Filament\Resources\Resumes\Pages;

use App\Filament\Resources\Resumes\ResumeResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditResume extends EditRecord
{
    protected static string $resource = ResumeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openStudio')
                ->label('Ouvrir dans le Studio')
                ->icon(Heroicon::OutlinedPaintBrush)
                ->color('primary')
                ->url(fn (): string => route('cv.studio', $this->record)),

            Action::make('exportPdf')
                ->label('Exporter PDF')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->url(fn (): string => route('cv.export.pdf', $this->record), shouldOpenInNewTab: true),

            DeleteAction::make(),
        ];
    }
}
