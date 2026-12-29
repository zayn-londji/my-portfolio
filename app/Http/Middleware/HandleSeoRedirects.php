<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use App\Models\SeoNotFoundLog;
use App\Models\SiteSetting;
use App\Services\SeoService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class HandleSeoRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            ! $request->isMethod('GET')
            && ! $request->isMethod('HEAD')
        ) {
            return $next($request);
        }

        if (
            $request->is('admin', 'admin/*', 'livewire', 'livewire/*', 'api', 'api/*', 'up')
        ) {
            return $next($request);
        }

        $currentPath = Redirect::normalizePath('/'.ltrim($request->path(), '/'));
        $map = Redirect::activeMap();
        $rule = $map[$currentPath] ?? null;

        if ($rule !== null) {
            try {
                DB::table('redirects')
                    ->where('id', $rule['id'])
                    ->update([
                        'hits' => DB::raw('hits + 1'),
                        'last_hit_at' => now(),
                    ]);
            } catch (Throwable) {
                // Never break the redirect response if hit counter update fails.
            }

            if ($rule['status_code'] === 410) {
                abort(410);
            }

            $target = trim((string) ($rule['to_url'] ?? ''));
            if (Redirect::isSafeDestination($target) && ! Redirect::wouldCreateLoop($currentPath, $target, $map)) {
                $normalizedTarget = Redirect::normalizePath($target);
                $isExternal = preg_match('/^https?:\/\//i', $target) === 1
                    && ! str_starts_with(mb_strtolower($target), mb_strtolower(rtrim($request->getSchemeAndHttpHost(), '/')));

                if ($isExternal || $normalizedTarget !== $currentPath) {
                    $statusCode = in_array($rule['status_code'], [301, 302, 307, 308], true)
                        ? $rule['status_code']
                        : 301;

                    return redirect()->to($target, $statusCode);
                }
            }
        }

        $response = $next($request);

        if ($response->getStatusCode() === 404 && ! $this->isIgnoredAssetPath($currentPath)) {
            $seo = app(SeoService::class);
            $hasUnpublished = $seo->hasUnpublishedMatchingSlug($currentPath);
            $parent = (SiteSetting::bool('seo_auto_redirect_parent', true) && ! $hasUnpublished)
                ? $seo->logicalParentPath($currentPath)
                : null;

            if (SiteSetting::bool('seo_enable_404_monitor', true)) {
                SeoNotFoundLog::recordHit($currentPath, $request, $parent);
            }

            if ($parent !== null && $parent !== $currentPath) {
                $configuredCode = (int) SiteSetting::get('seo_auto_redirect_parent_code', 301);
                $statusCode = in_array($configuredCode, [301, 302], true) ? $configuredCode : 301;

                return redirect()->to($parent, $statusCode);
            }
        }

        return $response;
    }

    private function isIgnoredAssetPath(string $path): bool
    {
        return preg_match('/\.(?:css|js|map|png|jpe?g|webp|gif|svg|ico|woff2?|ttf|eot|pdf|xml|txt|json|webmanifest|mp4|webm)$/i', $path) === 1
            || str_starts_with($path, '/build/')
            || str_starts_with($path, '/storage/')
            || str_starts_with($path, '/.well-known/');
    }
}
