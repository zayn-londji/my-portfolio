<?php

namespace App\Filament\Resources\SeoNotFoundLogs\Pages;

use App\Filament\Resources\SeoNotFoundLogs\SeoNotFoundLogResource;
use App\Models\SeoNotFoundLog;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListSeoNotFoundLogs extends ListRecords
{
    protected static string $resource = SeoNotFoundLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('purgeNoise')
                ->label('Nettoyer bruit bots')
                ->icon(Heroicon::OutlinedFunnel)
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Supprime uniquement les scans automatisés (.env, wp-content, xmlrpc.php, vendor, lockfiles…) tout en conservant vos vraies erreurs 404 SEO.')
                ->action(function (): void {
                    $deleted = SeoNotFoundLog::purgeNoiseLogs();

                    Notification::make()
                        ->title($deleted > 0 ? "{$deleted} scan(s) bot supprimé(s)" : 'Aucun scan bot détecté')
                        ->success()
                        ->send();
                }),

            Action::make('clearLogs')
                ->label('Vider le journal 404')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->action(function (): void {
                    SeoNotFoundLog::query()->delete();

                    Notification::make()
                        ->title('Journal 404 vidé')
                        ->success()
                        ->send();
                }),
        ];
    }
}
