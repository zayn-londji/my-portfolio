<?php

namespace App\Filament\Pages;

use App\Services\CacheMaintenanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class CacheManager extends Page
{
    protected string $view = 'filament.pages.cache-manager';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static string|UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?string $navigationLabel = 'Cache & Maintenance';

    protected static ?string $title = 'Cache & Maintenance';

    protected static ?int $navigationSort = 2;

    /**
     * @return array{
     *   cache_driver: string,
     *   config_cached: bool,
     *   routes_cached: bool,
     *   compiled_views_count: int,
     *   sitemap_cached: bool,
     *   redirects_cached: bool,
     *   settings_cached: bool,
     *   not_found_logs_count: int
     * }
     */
    public function getStatusProperty(): array
    {
        return app(CacheMaintenanceService::class)->status();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clearAll')
                ->label('Purger SEO + maintenance')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Purger le cache SEO et les caches techniques ?')
                ->modalDescription('Cette action invalide les caches SEO du site, puis efface séparément les vues Blade, la configuration, les routes et les événements. Elle ne vide pas le store de cache partagé.')
                ->action('clearAll'),

            Action::make('optimize')
                ->label('Optimiser pour la prod')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('primary')
                ->action('optimizeForProduction'),
        ];
    }

    public function clearSeo(): void
    {
        app(CacheMaintenanceService::class)->clearSeoCache();

        Notification::make()
            ->title('Cache SEO vidé')
            ->body('Sitemap XML, redirections 301 et paramètres SEO seront régénérés.')
            ->success()
            ->send();
    }

    public function clearApp(): void
    {
        app(CacheMaintenanceService::class)->clearApplicationCache();

        Notification::make()
            ->title('Caches SEO du site invalidés')
            ->body('Sitemap, redirections et paramètres seront régénérés au prochain accès.')
            ->success()
            ->send();
    }

    public function clearViews(): void
    {
        app(CacheMaintenanceService::class)->clearViews();

        Notification::make()
            ->title('Vues Blade recompilées')
            ->body('Le cache des templates Blade a été effacé.')
            ->success()
            ->send();
    }

    public function clearConfigAndRoutes(): void
    {
        app(CacheMaintenanceService::class)->clearConfigAndRoutes();

        Notification::make()
            ->title('Configuration & routes effacées')
            ->body('Les caches config, routes et événements ont été supprimés.')
            ->success()
            ->send();
    }

    public function clearAll(): void
    {
        app(CacheMaintenanceService::class)->clearAll();

        Notification::make()
            ->title('Caches SEO et techniques invalidés')
            ->body('Les caches du site, les vues Blade, la configuration et les routes seront régénérés au prochain accès.')
            ->success()
            ->send();
    }

    public function optimizeForProduction(): void
    {
        app(CacheMaintenanceService::class)->optimizeForProduction();

        Notification::make()
            ->title('Cache de production régénéré')
            ->body('Configuration, routes et vues Blade ont été mises en cache.')
            ->success()
            ->send();
    }
}
