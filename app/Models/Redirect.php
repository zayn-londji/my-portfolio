<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Redirect extends Model
{
    public const CACHE_KEY = 'zayn_seo_redirects_map';

    protected $fillable = [
        'from_path',
        'to_url',
        'status_code',
        'is_active',
        'hits',
        'last_hit_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'status_code' => 'integer',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $redirect): void {
            $redirect->from_path = self::normalizePath((string) $redirect->from_path);
            if ($redirect->status_code === 410) {
                $redirect->to_url = null;
            } elseif (trim((string) $redirect->to_url) === '') {
                $redirect->to_url = '/';
            }
        });

        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function normalizePath(string $path): string
    {
        $trimmed = trim($path);
        if ($trimmed === '') {
            return '/';
        }

        if (preg_match('/^https?:\/\//i', $trimmed) === 1) {
            $parsed = parse_url($trimmed, PHP_URL_PATH);
            $trimmed = is_string($parsed) ? $parsed : '/';
        }

        $trimmed = explode('?', $trimmed, 2)[0];
        $trimmed = '/'.ltrim($trimmed, '/');

        if ($trimmed !== '/') {
            $trimmed = rtrim($trimmed, '/');
        }

        return mb_strtolower($trimmed);
    }

    public static function isSafeDestination(string $destination): bool
    {
        $destination = trim($destination);
        if ($destination === '' || preg_match('/[\r\n]/', $destination) === 1) {
            return false;
        }

        if (preg_match('/^https?:\/\//i', $destination) === 1) {
            return filter_var($destination, FILTER_VALIDATE_URL) !== false
                && in_array(strtolower((string) parse_url($destination, PHP_URL_SCHEME)), ['http', 'https'], true);
        }

        return str_starts_with($destination, '/') && ! str_starts_with($destination, '//')
            && ! str_contains($destination, '\\');
    }

    /** @param array<string, array{id: int, to_url: ?string, status_code: int}>|null $map */
    public static function wouldCreateLoop(string $fromPath, string $destination, ?array $map = null): bool
    {
        if (! self::isSafeDestination($destination) || preg_match('/^https?:\/\//i', trim($destination)) === 1) {
            return false;
        }

        $from = self::normalizePath($fromPath);
        $map ??= self::activeMap();
        $cursor = self::normalizePath($destination);
        $visited = [];

        while (isset($map[$cursor])) {
            if ($cursor === $from || isset($visited[$cursor])) {
                return true;
            }
            $visited[$cursor] = true;

            $next = trim((string) ($map[$cursor]['to_url'] ?? ''));
            if ($next === '' || preg_match('/^https?:\/\//i', $next) === 1) {
                return false;
            }
            $cursor = self::normalizePath($next);
        }

        return $cursor === $from;
    }

    /**
     * @return array<string, array{id: int, to_url: ?string, status_code: int}>
     */
    public static function activeMap(): array
    {
        if (! Schema::hasTable('redirects')) {
            return [];
        }

        return Cache::remember(self::CACHE_KEY, 3600, function (): array {
            return self::query()
                ->where('is_active', true)
                ->get(['id', 'from_path', 'to_url', 'status_code'])
                ->mapWithKeys(fn (self $redirect): array => [
                    self::normalizePath($redirect->from_path) => [
                        'id' => $redirect->id,
                        'to_url' => $redirect->to_url,
                        'status_code' => (int) $redirect->status_code,
                    ],
                ])
                ->all();
        });
    }
}
