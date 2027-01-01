<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class SeoNotFoundLog extends Model
{
    public const MAX_LOGS = 500;

    /** @var list<string> */
    private const NOISE_PREFIXES = [
        '/build/',
        '/storage/',
        '/wp-content',
        '/wp-includes',
        '/wp-admin',
        '/wp-login',
        '/wp-json',
        '/wp-cron',
        '/xmlrpc',
        '/phpmyadmin',
        '/pma',
        '/adminer',
        '/cgi-bin',
        '/vendor',
        '/node_modules',
        '/composer',
        '/package',
        '/pipfile',
        '/gemfile',
        '/go.mod',
        '/go.sum',
        '/bun.lock',
        '/pnpm-lock',
        '/yarn.lock',
        '/lib',
        '/backup',
        '/backups',
        '/db',
        '/dump',
        '/actuator',
        '/server-status',
        '/boaform',
        '/autodiscover',
        '/ecp',
        '/_profiler',
        '/_debugbar',
        '/_environment',
        '/clockwork',
        '/horizon',
        '/telescope',
        '/phpinfo',
        '/info',
        '/administrator',
        '/graphql',
        '/web.config',
        '/webroot',
        '/sites/default',
        '/files',
        '/uploads',
        '/docs/channels',
        '/docs/client_api_guide',
        '/docs/javascript_quick_start',
        '/timeline/v2',
        '/js/filament',
        '/css/filament',
    ];

    protected $table = 'seo_404_logs';

    protected $fillable = [
        'path',
        'referer',
        'user_agent',
        'hits',
        'redirected_to',
        'last_hit_at',
    ];

    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    public static function isNoisePath(string $path): bool
    {
        $normalized = Redirect::normalizePath($path);

        // Hidden dotfiles/segments (/.env, /.git, /.aws, /.htaccess, /.well-known/...)
        if (str_contains($normalized, '/.')) {
            return true;
        }

        // Static assets, source files, backups, tilde files, lockfiles & probe extensions
        if (str_ends_with($normalized, '~') || preg_match('/\.(?:css|js|map|png|jpe?g|webp|gif|svg|ico|woff2?|ttf|eot|pdf|xml|txt|json|webmanifest|mp4|webm|php|phtml|sql|zip|tar|gz|tgz|rar|7z|bak|old|orig|save|swp|lock|ya?ml|toml|sum|env|ini|log|sh|bash|bat|cmd|asp|aspx|jsp|cgi|cfm|html?|conf|config|dist|inc)$/i', $normalized) === 1) {
            return true;
        }

        foreach (self::NOISE_PREFIXES as $prefix) {
            if ($normalized === $prefix || str_starts_with($normalized, rtrim($prefix, '/').'/')) {
                return true;
            }
        }

        return false;
    }

    public static function purgeNoiseLogs(): int
    {
        if (! Schema::hasTable('seo_404_logs')) {
            return 0;
        }

        $idsToDelete = [];
        DB::table('seo_404_logs')->select(['id', 'path'])->orderBy('id')->chunkById(200, function ($rows) use (&$idsToDelete): void {
            foreach ($rows as $row) {
                if (self::isNoisePath((string) $row->path)) {
                    $idsToDelete[] = $row->id;
                }
            }
        });

        if ($idsToDelete === []) {
            return 0;
        }

        return DB::table('seo_404_logs')->whereIn('id', $idsToDelete)->delete();
    }

    public static function recordHit(string $normalizedPath, Request $request, ?string $redirectedTo = null): void
    {
        try {
            if (! Schema::hasTable('seo_404_logs')) {
                return;
            }

            $path = Str::limit(Redirect::normalizePath($normalizedPath), 255, '');
            if (self::isNoisePath($path)) {
                return;
            }

            $referer = trim((string) $request->headers->get('referer', ''));
            $referer = $referer !== '' ? Str::limit($referer, 500, '') : null;
            $userAgent = trim((string) $request->userAgent());
            $userAgent = $userAgent !== '' ? Str::limit($userAgent, 255, '') : null;
            $now = now();

            $existing = DB::table('seo_404_logs')->where('path', $path)->first(['id', 'redirected_to']);

            if ($existing !== null) {
                $update = [
                    'hits' => DB::raw('hits + 1'),
                    'last_hit_at' => $now,
                    'updated_at' => $now,
                ];
                if ($referer !== null) {
                    $update['referer'] = $referer;
                }
                if ($userAgent !== null) {
                    $update['user_agent'] = $userAgent;
                }
                if ($redirectedTo !== null) {
                    $update['redirected_to'] = Str::limit($redirectedTo, 255, '');
                }

                DB::table('seo_404_logs')->where('id', $existing->id)->update($update);

                return;
            }

            DB::table('seo_404_logs')->insert([
                'path' => $path,
                'referer' => $referer,
                'user_agent' => $userAgent,
                'hits' => 1,
                'redirected_to' => $redirectedTo !== null ? Str::limit($redirectedTo, 255, '') : null,
                'last_hit_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            self::pruneExcessLogs();
        } catch (Throwable) {
            // Never interrupt a 404 or redirect response if logging fails.
        }
    }

    private static function pruneExcessLogs(): void
    {
        $total = DB::table('seo_404_logs')->count();
        if ($total <= self::MAX_LOGS) {
            return;
        }

        $excess = $total - self::MAX_LOGS;
        $oldIds = DB::table('seo_404_logs')
            ->orderBy('last_hit_at')
            ->orderBy('id')
            ->limit($excess)
            ->pluck('id');

        if ($oldIds->isNotEmpty()) {
            DB::table('seo_404_logs')->whereIn('id', $oldIds->all())->delete();
        }
    }
}
