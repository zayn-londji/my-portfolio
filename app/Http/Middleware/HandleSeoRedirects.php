<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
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

        $map = Redirect::activeMap();
        if ($map === []) {
            return $next($request);
        }

        $currentPath = Redirect::normalizePath('/'.ltrim($request->path(), '/'));
        $rule = $map[$currentPath] ?? null;

        if ($rule === null) {
            return $next($request);
        }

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
        if (! Redirect::isSafeDestination($target) || Redirect::wouldCreateLoop($currentPath, $target, $map)) {
            return $next($request);
        }

        $normalizedTarget = Redirect::normalizePath($target);
        $isExternal = preg_match('/^https?:\/\//i', $target) === 1
            && ! str_starts_with(mb_strtolower($target), mb_strtolower(rtrim($request->getSchemeAndHttpHost(), '/')));

        if (! $isExternal && $normalizedTarget === $currentPath) {
            return $next($request);
        }

        $statusCode = in_array($rule['status_code'], [301, 302, 307, 308], true)
            ? $rule['status_code']
            : 301;

        return redirect()->to($target, $statusCode);
    }
}
