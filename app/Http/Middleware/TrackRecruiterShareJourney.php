<?php

namespace App\Http\Middleware;

use App\Services\Cv\CvShareTrackingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackRecruiterShareJourney
{
    private const EXCLUDED_PREFIXES = [
        'admin',
        'livewire',
        'cv-studio',
        'cv/partage',
        'mon-espace',
        'up',
        'storage',
        'build',
        'sitemap',
        'robots',
        'llms',
        'favicon',
        'connexion',
        'inscription',
        'deconnexion',
        'auth',
        'api',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Zero overhead for regular visitors without the recruiter referral cookie
        if (! $request->cookies->has(CvShareTrackingService::COOKIE_NAME) || $request->user() !== null) {
            return $response;
        }

        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return $response;
        }

        if ($response->getStatusCode() >= 400) {
            return $response;
        }

        $trimmedPath = trim($request->path(), '/');
        $excludedPrefixes = array_filter([
            ...self::EXCLUDED_PREFIXES,
            trim((string) config('app.admin_path'), '/'),
        ]);

        foreach ($excludedPrefixes as $prefix) {
            if ($trimmedPath === $prefix || str_starts_with($trimmedPath, $prefix.'/')) {
                return $response;
            }
        }

        $tracker = app(CvShareTrackingService::class);
        $link = $tracker->resolveLinkFromCookie($request);
        if (! $link) {
            return $response;
        }

        $displayPath = $trimmedPath === '' ? '/' : '/'.$trimmedPath;
        $tracker->recordEvent(
            $link,
            $request,
            'page_visited',
            $displayPath,
            $tracker->humanPageTitle($displayPath)
        );

        return $response;
    }
}
