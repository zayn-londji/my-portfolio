<?php

namespace App\Services\Proposals;

use App\Mail\ProposalActivityAlertMail;
use App\Models\Proposal;
use App\Models\ProposalEvent;
use App\Models\ProposalResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class ProposalTrackingService
{
    public function isAdminPreview(Request $request): bool
    {
        return $request->boolean('preview')
            && auth()->check()
            && (bool) auth()->user()?->is_admin;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function recordEvent(
        Proposal $proposal,
        Request $request,
        string $eventType,
        array $meta = [],
        bool $ignoreAdminPreviewCheck = false,
        ?ProposalResponse $response = null
    ): ?ProposalEvent {
        if (! $ignoreAdminPreviewCheck && $this->isAdminPreview($request)) {
            return null;
        }

        $ua = (string) $request->userAgent();
        if ($this->isBot($ua)) {
            return null;
        }

        $visitorKey = $this->makeVisitorKey($request, $proposal);

        // Deduplicate repeated opens within 5 minutes for the same visitor
        if ($eventType === 'opened') {
            $recentExists = ProposalEvent::query()
                ->where('proposal_id', $proposal->id)
                ->where('visitor_key', $visitorKey)
                ->where('event_type', 'opened')
                ->where('created_at', '>=', now()->subMinutes(5))
                ->exists();

            if ($recentExists) {
                return null;
            }
        }

        $isFirstOpenForVisitor = false;
        if ($eventType === 'opened') {
            $isFirstOpenForVisitor = ! ProposalEvent::query()
                ->where('proposal_id', $proposal->id)
                ->where('visitor_key', $visitorKey)
                ->where('event_type', 'opened')
                ->exists();
        }

        $event = ProposalEvent::create([
            'proposal_id' => $proposal->id,
            'visitor_key' => $visitorKey,
            'event_type' => Str::limit($eventType, 40, ''),
            'device_type' => $this->detectDevice($ua),
            'browser' => $this->detectBrowser($ua),
            'meta' => empty($meta) ? null : $meta,
            'created_at' => now(),
        ]);

        if ($eventType === 'opened') {
            $updates = [
                'last_opened_at' => now(),
            ];
            if ($proposal->first_opened_at === null) {
                $updates['first_opened_at'] = now();
            }
            if (in_array($proposal->status, ['draft', 'ready', 'sent'], true)) {
                $updates['status'] = 'viewed';
            }

            $proposal->increment('views_count', 1, $updates);
            if ($isFirstOpenForVisitor) {
                $proposal->increment('unique_views_count');
            }

            $this->maybeSendFirstOpenAlert($proposal, $event);
        } elseif ($eventType === 'pdf_downloaded') {
            $proposal->increment('pdf_downloads_count');
        } elseif ($eventType === 'whatsapp_clicked') {
            $proposal->increment('whatsapp_clicks_count');
        } elseif ($eventType === 'response_submitted') {
            if (! in_array($proposal->status, ['accepted', 'archived'], true)) {
                $proposal->update(['status' => 'responded']);
            }

            $this->maybeSendResponseAlert($proposal, $event, $response);
        }

        return $event;
    }

    private function maybeSendFirstOpenAlert(Proposal $proposal, ProposalEvent $event): void
    {
        if (! $proposal->notify_on_open) {
            return;
        }

        $recipient = $proposal->notificationRecipientEmail();
        if ($recipient === null) {
            return;
        }

        // Atomic anti-spam guard: send only once per proposal
        $claimed = Proposal::query()
            ->whereKey($proposal->id)
            ->whereNull('first_open_notified_at')
            ->update(['first_open_notified_at' => now()]);

        if ($claimed !== 1) {
            return;
        }

        try {
            Mail::to($recipient)->send(new ProposalActivityAlertMail(
                proposal: $proposal->fresh() ?? $proposal,
                alertType: 'first_open',
                event: $event,
            ));
        } catch (Throwable $e) {
            Log::warning('Proposal first-open email alert failed', [
                'proposal_id' => $proposal->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function maybeSendResponseAlert(Proposal $proposal, ProposalEvent $event, ?ProposalResponse $response = null): void
    {
        if (! $proposal->notify_on_response) {
            return;
        }

        $recipient = $proposal->notificationRecipientEmail();
        if ($recipient === null) {
            return;
        }

        $resolvedResponse = $response ?? $proposal->responses()->latest()->first();

        try {
            Mail::to($recipient)->send(new ProposalActivityAlertMail(
                proposal: $proposal->fresh() ?? $proposal,
                alertType: 'response_submitted',
                event: $event,
                response: $resolvedResponse,
            ));
        } catch (Throwable $e) {
            Log::warning('Proposal response email alert failed', [
                'proposal_id' => $proposal->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function makeVisitorKey(Request $request, Proposal $proposal): string
    {
        $raw = $proposal->id.'|'.$request->ip().'|'.$request->userAgent();

        return hash_hmac('sha256', $raw, (string) config('app.key'));
    }

    public function isBot(string $ua): bool
    {
        if (trim($ua) === '') {
            return false;
        }

        return (bool) preg_match(
            '/(bot|crawl|spider|slurp|mediapartners|facebookexternalhit|telegrambot|twitterbot|linkedinbot|embedly|quora|pinterest|slackbot|discordbot|curl|wget|headlesschrome)|^whatsapp\//i',
            $ua
        );
    }

    public function detectDevice(string $ua): string
    {
        if (preg_match('/(ipad|tablet|playbook|silk)|(android(?!.*mobi))/i', $ua)) {
            return 'tablet';
        }

        if (preg_match('/(mobi|iphone|ipod|android.*mobile|windows phone|blackberry)/i', $ua)) {
            return 'mobile';
        }

        return 'desktop';
    }

    public function detectBrowser(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'WhatsApp') => 'WhatsApp In-App',
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Navigateur',
        };
    }
}
