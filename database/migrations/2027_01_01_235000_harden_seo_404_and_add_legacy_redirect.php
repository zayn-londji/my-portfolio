<?php

use App\Models\Redirect;
use App\Models\SeoNotFoundLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('redirects')) {
            Redirect::firstOrCreate(
                ['from_path' => Redirect::normalizePath('/type_projet/creation-de-site-web')],
                [
                    'to_url' => '/services',
                    'status_code' => 301,
                    'is_active' => true,
                    'notes' => 'Ancien site WP — Taxonomie type_projet/creation-de-site-web',
                ]
            );

            Cache::forget(Redirect::CACHE_KEY);
        }

        SeoNotFoundLog::purgeNoiseLogs();
    }

    public function down(): void
    {
        if (Schema::hasTable('redirects')) {
            Redirect::query()
                ->where('from_path', Redirect::normalizePath('/type_projet/creation-de-site-web'))
                ->where('to_url', '/services')
                ->where('status_code', 301)
                ->delete();

            Cache::forget(Redirect::CACHE_KEY);
        }
    }
};
