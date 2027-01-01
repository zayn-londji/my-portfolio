<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'X-Permitted-Cross-Domain-Policies' => 'none',
        ];

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        if (app()->environment('production') && $request->isSecure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $this->applyContentSecurityPolicy($response);

        return $response;
    }

    private function applyContentSecurityPolicy(Response $response): void
    {
        $mode = strtolower((string) config('security.csp_mode', 'report-only'));
        if ($mode === 'off') {
            return;
        }

        $headerName = $mode === 'enforce'
            ? 'Content-Security-Policy'
            : 'Content-Security-Policy-Report-Only';

        if ($response->headers->has($headerName)) {
            return;
        }

        $reportUri = (string) config('security.csp_report_uri', '/api/csp-report');

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'self'",
            "frame-ancestors 'self'",
            "form-action 'self' https://www.paypal.com https://www.sandbox.paypal.com https://checkout.fapshi.com https://sandbox.fapshi.com",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.googletagmanager.com https://www.google-analytics.com https://connect.facebook.net https://www.clarity.ms https://*.clarity.ms https://plausible.io https://cloud.umami.is https://analytics.tiktok.com https://snap.licdn.com https://static.hotjar.com https://script.hotjar.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net",
            "font-src 'self' data: https://fonts.gstatic.com https://fonts.bunny.net",
            "img-src 'self' data: blob: https:",
            "media-src 'self' blob: https:",
            "worker-src 'self' blob:",
            "connect-src 'self' https://www.google-analytics.com https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://www.clarity.ms https://*.clarity.ms https://plausible.io https://cloud.umami.is",
            "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://www.loom.com https://www.googletagmanager.com",
        ];

        if ($reportUri !== '') {
            $directives[] = 'report-uri '.$reportUri;
        }

        $response->headers->set($headerName, implode('; ', $directives));
    }
}
