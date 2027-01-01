<?php

namespace App\Listeners;

use App\Mail\AdminSecurityAlertMail;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendAdminLoginAlert
{
    public function handleLogin(Login $event): void
    {
        if (! config('security.admin_login_alerts', true)) {
            return;
        }

        if (! $event->user instanceof User || ! (bool) $event->user->is_admin) {
            return;
        }

        $request = request();
        $ip = (string) ($request->ip() ?: 'inconnue');
        $dedupKey = 'admin-login-alert:'.$event->user->id.':'.sha1($ip);

        if (! Cache::add($dedupKey, true, 60)) {
            return;
        }

        $this->sendAlert(
            admin: $event->user,
            alertType: 'login',
            ip: $ip,
            userAgent: $request->userAgent(),
            requestPath: '/'.ltrim($request->path(), '/'),
        );
    }

    public function handleFailed(Failed $event): void
    {
        if (! config('security.admin_login_alerts', true)) {
            return;
        }

        $admin = null;
        if ($event->user instanceof User && (bool) $event->user->is_admin) {
            $admin = $event->user;
        } else {
            $email = strtolower(trim((string) ($event->credentials['email'] ?? '')));
            if ($email !== '') {
                $admin = User::query()
                    ->where('email', $email)
                    ->where('is_admin', true)
                    ->first();
            }
        }

        if (! $admin instanceof User) {
            return;
        }

        $request = request();
        $ip = (string) ($request->ip() ?: 'inconnue');
        $counterKey = 'admin-failed-login:'.$admin->id.':'.sha1($ip);

        $attempts = (int) Cache::get($counterKey, 0) + 1;
        Cache::put($counterKey, $attempts, now()->addMinutes(15));

        $thresholds = array_map('intval', (array) config('security.admin_failed_alert_thresholds', [3, 10]));
        if (! in_array($attempts, $thresholds, true)) {
            return;
        }

        $this->sendAlert(
            admin: $admin,
            alertType: 'failed_attempts',
            ip: $ip,
            userAgent: $request->userAgent(),
            requestPath: '/'.ltrim($request->path(), '/'),
            failedAttempts: $attempts,
        );
    }

    private function sendAlert(
        User $admin,
        string $alertType,
        string $ip,
        ?string $userAgent,
        string $requestPath,
        int $failedAttempts = 0,
    ): void {
        $recipient = trim((string) (config('security.admin_alert_email') ?: $admin->email));
        if ($recipient === '') {
            return;
        }

        try {
            Mail::to($recipient)->send(new AdminSecurityAlertMail(
                admin: $admin,
                alertType: $alertType,
                ipAddress: $ip,
                deviceSummary: $this->summarizeUserAgent($userAgent),
                requestPath: Str::limit($requestPath, 160, ''),
                occurredAt: now()->format('d/m/Y à H:i:s').' '.config('app.timezone', 'UTC'),
                failedAttempts: $failedAttempts,
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function summarizeUserAgent(?string $userAgent): string
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return 'Navigateur inconnu';
        }

        $device = match (true) {
            str_contains($ua, 'iPad'), str_contains($ua, 'Tablet') => 'Tablette',
            str_contains($ua, 'Mobile'), str_contains($ua, 'iPhone'), str_contains($ua, 'Android') => 'Mobile',
            default => 'Desktop',
        };

        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS X'), str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'OS inconnu',
        };

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/'), str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Navigateur inconnu',
        };

        return "{$device} · {$os} · {$browser}";
    }
}
