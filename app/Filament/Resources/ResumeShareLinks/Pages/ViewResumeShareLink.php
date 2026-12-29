<?php

namespace App\Filament\Resources\ResumeShareLinks\Pages;

use App\Filament\Resources\ResumeShareLinks\ResumeShareLinkResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewResumeShareLink extends ViewRecord
{
    protected static string $resource = ResumeShareLinkResource::class;

    protected string $view = 'filament.resources.resume-share-links.view';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openPublic')
                ->label('Ouvrir le lien')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('primary')
                ->url(fn (): string => $this->record->publicUrl(), shouldOpenInNewTab: true),

            Action::make('toggleActive')
                ->label(fn (): string => $this->record->is_active ? 'Révoquer le lien' : 'Réactiver le lien')
                ->color(fn (): string => $this->record->is_active ? 'warning' : 'success')
                ->action(function (): void {
                    $this->record->forceFill(['is_active' => ! $this->record->is_active])->save();
                    $this->record->refresh();
                    Notification::make()
                        ->title($this->record->is_active ? 'Lien réactivé' : 'Lien révoqué')
                        ->success()
                        ->send();
                }),
        ];
    }
}
