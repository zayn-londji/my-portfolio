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

    public static function recordHit(string $normalizedPath, Request $request, ?string $redirectedTo = null): void
    {
        try {
            if (! Schema::hasTable('seo_404_logs')) {
                return;
            }

            $path = Str::limit(Redirect::normalizePath($normalizedPath), 255, '');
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
        } catch (Throwable) {
            // Never interrupt a 404 or redirect response if logging fails.
        }
    }
}
