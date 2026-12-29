<?php

namespace App\Services;

use App\Models\Redirect;
use App\Models\SeoNotFoundLog;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class CacheMaintenanceService
{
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
    public function status(): array
    {
        $viewsFiles = glob(storage_path('framework/views/*.php')) ?: [];
        $routeCacheFiles = glob(base_path('bootstrap/cache/routes-*.php')) ?: [];

        return [
            'cache_driver' => (string) config('cache.default', 'database'),
            'config_cached' => is_file(base_path('bootstrap/cache/config.php')),
            'routes_cached' => $routeCacheFiles !== [],
            'compiled_views_count' => count($viewsFiles),
            'sitemap_cached' => Cache::has('zayn_seo_sitemap_xml'),
            'redirects_cached' => Cache::has(Redirect::CACHE_KEY),
            'settings_cached' => Cache::has(SiteSetting::CACHE_KEY),
            'not_found_logs_count' => Schema::hasTable('seo_404_logs')
                ? SeoNotFoundLog::query()->count()
                : 0,
        ];
    }

    public function clearSeoCache(): void
    {
        Cache::forget(SiteSetting::CACHE_KEY);
        Cache::forget(Redirect::CACHE_KEY);
        Cache::forget('zayn_seo_sitemap_xml');
    }

    public function clearApplicationCache(): void
    {
        // Keep this action scoped to the site's small visitor-facing SEO cache.
        $this->clearSeoCache();
    }

    public function clearViews(): void
    {
        Artisan::call('view:clear');
    }

    public function clearConfigAndRoutes(): void
    {
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('event:clear');
    }

    public function clearAll(): void
    {
        $this->clearApplicationCache();
        $this->clearViews();
        $this->clearConfigAndRoutes();
    }

    public function optimizeForProduction(): void
    {
        $this->clearSeoCache();
        Artisan::call('config:cache');
        Artisan::call('route:cache');
        Artisan::call('view:cache');
    }
}
