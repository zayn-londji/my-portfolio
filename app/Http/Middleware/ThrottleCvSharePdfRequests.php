<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ThrottleCvSharePdfRequests
{
    private const MAX_ATTEMPTS = 20;
    private const DECAY_SECONDS = 60;

    public function __construct(private readonly RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->route('token', '');
        $routeName = (string) $request->route()?->getName();
        $key = 'cv-share-pdf:'.hash('sha256', $routeName.'|'.$token);

        if ($this->limiter->tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return response('Trop de demandes. Réessayez dans une minute.', 429)
                ->header('Retry-After', (string) $this->limiter->availableIn($key));
        }

        $this->limiter->hit($key, self::DECAY_SECONDS);

        return $next($request);
    }
}
