<?php

namespace App\Models\Concerns;

use App\Models\Redirect;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

trait TracksSlugRedirects
{
    abstract public static function seoPathPrefix(): string;

    public static function bootTracksSlugRedirects(): void
    {
        static::updated(function (Model $model): void {
            if (! SiteSetting::bool('seo_auto_redirect_slug_change', true)) {
                return;
            }

            if (! $model->wasChanged('slug')) {
                return;
            }

            if (! Schema::hasTable('redirects')) {
                return;
            }

            $oldSlug = trim((string) $model->getOriginal('slug'));
            $newSlug = trim((string) $model->getAttribute('slug'));

            if ($oldSlug === '' || $newSlug === '' || $oldSlug === $newSlug) {
                return;
            }

            $prefix = '/'.trim(static::seoPathPrefix(), '/');
            $oldPath = Redirect::normalizePath($prefix.'/'.$oldSlug);
            $newPath = Redirect::normalizePath($prefix.'/'.$newSlug);

            if ($oldPath === $newPath) {
                return;
            }

            // Remove any inverse redirect if reverting to an older slug.
            Redirect::query()->where('from_path', $newPath)->delete();

            // Flatten existing chains pointing to the old path.
            Redirect::query()
                ->where('to_url', $oldPath)
                ->update(['to_url' => $newPath]);

            Cache::forget(Redirect::CACHE_KEY);

            if (Redirect::wouldCreateLoop($oldPath, $newPath)) {
                return;
            }

            Redirect::updateOrCreate(
                ['from_path' => $oldPath],
                [
                    'to_url' => $newPath,
                    'status_code' => 301,
                    'is_active' => true,
                    'notes' => 'Auto-redirect 301 (changement de slug)',
                ]
            );
        });
    }
}
