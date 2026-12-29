<?php

namespace App\Services\Cv;

use App\Models\ResumeShareEvent;
use App\Models\ResumeShareLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Throwable;

class CvShareTrackingService
{
    public const COOKIE_NAME = 'zl_cv_ref';
    public const COOKIE_LIFETIME_MINUTES = 10080; // 7 days

    public function resolveLinkFromToken(string $token): ?ResumeShareLink
    {
        if (trim($token) === '') {
            return null;
        }

        return ResumeShareLink::with(['resume', 'user'])
            ->where('token', $token)
            ->first();
    }

    public function resolveLinkFromCookie(Request $request): ?ResumeShareLink
    {
        $token = (string) $request->cookie(self::COOKIE_NAME, '');
        if ($token === '') {
            return null;
        }

        $link = ResumeShareLink::with(['resume', 'user'])
            ->where('token', $token)
            ->where('is_active', true)
            ->first();

        if (! $link) {
            return null;
        }

        // Continue tracking active browsing for up to 7 days after expiration
        if ($link->expires_at !== null && $link->expires_at->lt(now()->subDays(7))) {
            return null;
        }

        return $link;
    }

    public function makeCookie(ResumeShareLink $link): Cookie
    {
        return cookie(
            self::COOKIE_NAME,
            $link->token,
            self::COOKIE_LIFETIME_MINUTES,
            '/',
            null,
            null,
            true,
            false,
            'lax'
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function recordEvent(
        ResumeShareLink $link,
        Request $request,
        string $eventType,
        ?string $path = null,
        ?string $pageTitle = null,
        array $meta = []
    ): ?ResumeShareEvent {
        $ua = (string) $request->userAgent();
        if ($this->isBot($ua)) {
            return null;
        }

        $visitorKey = $this->makeVisitorKey($request, $link);
        $cleanPath = $path !== null ? Str::limit('/'.ltrim($path, '/'), 250, '') : null;
        $cleanTitle = $pageTitle !== null ? Str::limit(trim($pageTitle), 175, '') : ($cleanPath ? $this->humanPageTitle($cleanPath) : null);

        // Deduplicate rapid repeated opens or page reloads within 5 minutes
        if (in_array($eventType, ['cv_opened', 'page_visited'], true)) {
            $recentExists = ResumeShareEvent::where('share_link_id', $link->id)
                ->where('visitor_key', $visitorKey)
                ->where('event_type', $eventType)
                ->where('path', $cleanPath)
                ->where('created_at', '>=', now()->subMinutes(5))
                ->exists();

            if ($recentExists) {
                return null;
            }
        }

        $referrer = (string) $request->headers->get('referer', '');
        $cleanReferrer = $referrer !== '' ? Str::limit($referrer, 250, '') : null;

        $event = ResumeShareEvent::create([
            'share_link_id' => $link->id,
            'resume_id' => $link->resume_id,
            'visitor_key' => $visitorKey,
            'event_type' => Str::limit($eventType, 40, ''),
            'path' => $cleanPath,
            'page_title' => $cleanTitle,
            'referrer' => $cleanReferrer,
            'device_type' => $this->detectDevice($ua),
            'browser' => $this->detectBrowser($ua),
            'meta' => empty($meta) ? null : $meta,
            'created_at' => now(),
        ]);

        $updates = ['last_activity_at' => now()];
        if ($link->first_opened_at === null && $eventType === 'cv_opened') {
            $updates['first_opened_at'] = now();
        }
        $link->forceFill($updates)->saveQuietly();

        if ($eventType === 'cv_opened') {
            $link->increment('views_count');
            $link->resume?->increment('share_views_count');
        } elseif (in_array($eventType, ['pdf_downloaded', 'pack_downloaded', 'letter_downloaded'], true)) {
            $link->increment('downloads_count');
            $link->resume?->increment('share_downloads_count');
        } elseif ($eventType === 'page_visited') {
            $link->increment('site_visits_count');
        }

        $link->refresh();
        $this->maybeNotifyOwner($link, $event);

        return $event;
    }

    public function humanPageTitle(string $path): string
    {
        $normalized = '/'.trim($path, '/');

        return match (true) {
            $normalized === '/' => 'Accueil portfolio',
            $normalized === '/etudes-de-cas' => 'Études de cas',
            str_starts_with($normalized, '/etudes-de-cas/') => 'Étude de cas : '.Str::headline(Str::after($normalized, '/etudes-de-cas/')),
            $normalized === '/services' => 'Services & Offres',
            $normalized === '/formations' => 'Formations',
            str_starts_with($normalized, '/formations/') => 'Formation : '.Str::headline(Str::after($normalized, '/formations/')),
            $normalized === '/blog' => 'Blog & Articles',
            str_starts_with($normalized, '/blog/') => 'Article : '.Str::headline(Str::after($normalized, '/blog/')),
            $normalized === '/a-propos' => 'À propos',
            $normalized === '/contact' => 'Page Contact',
            default => $normalized,
        };
    }

    private function maybeNotifyOwner(ResumeShareLink $link, ResumeShareEvent $event): void
    {
        if (! $link->notify_on_open || blank($link->user?->email)) {
            return;
        }

        $shouldNotify = ($event->event_type === 'cv_opened' && $link->views_count === 1)
            || in_array($event->event_type, ['pdf_downloaded', 'pack_downloaded', 'contact_submitted'], true);

        if (! $shouldNotify) {
            return;
        }

        try {
            $who = trim(implode(' — ', array_filter([$link->recipient_name, $link->recipient_company])));
            $subject = '[CV Studio] '.$event->eventLabel().' — '.$link->label;
            $body = "Activité détectée sur votre lien de partage CV :\n\n"
                ."Lien : {$link->label}".($who !== '' ? " ({$who})" : '')."\n"
                ."Action : {$event->eventLabel()}\n"
                .($event->page_title ? "Page : {$event->page_title}\n" : '')
                ."Appareil : {$event->device_type} / {$event->browser}\n"
                ."Date : {$event->created_at?->format('d/m/Y H:i')}\n\n"
                ."Totaux : {$link->views_count} vue(s) CV · {$link->downloads_count} téléchargement(s) · {$link->site_visits_count} page(s) site.\n";

            Mail::raw($body, function ($message) use ($link, $subject): void {
                $message->to($link->user->email)->subject($subject);
            });
        } catch (Throwable) {
            // Never disrupt recruiter experience if mail transport is unconfigured
        }
    }

    private function makeVisitorKey(Request $request, ResumeShareLink $link): string
    {
        return hash_hmac(
            'sha256',
            ($request->ip() ?? '0.0.0.0').'|'.$link->id.'|'.now()->format('Y-m-d'),
            (string) config('app.key')
        );
    }

    private function isBot(string $ua): bool
    {
        if ($ua === '') {
            return false;
        }

        return preg_match('/bot|crawler|spider|slurp|lighthouse|headless|facebookexternalhit|linkedinbot|whatsapp|preview/i', $ua) === 1;
    }

    private function detectDevice(string $ua): string
    {
        if (preg_match('/ipad|tablet|playbook|silk/i', $ua) === 1) {
            return 'tablet';
        }
        if (preg_match('/mobile|android|iphone|ipod|opera mini|iemobile/i', $ua) === 1) {
            return 'mobile';
        }

        return 'desktop';
    }

    private function detectBrowser(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Autre',
        };
    }
}
