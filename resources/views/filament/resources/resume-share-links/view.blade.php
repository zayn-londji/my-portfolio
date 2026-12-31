<x-filament-panels::page>
    @php
        $link = $this->record->loadMissing(['resume', 'events']);
        $events = $link->events;
    @endphp

    <div class="ztrack-stack">
        <div class="ztrack-kpi-grid">
            <div class="ztrack-kpi-card">
                <div class="ztrack-kpi-label">Vues du CV</div>
                <div class="ztrack-kpi-value">{{ $link->views_count }}</div>
                <div class="ztrack-kpi-sub">Ouvertures enregistrées</div>
            </div>
            <div class="ztrack-kpi-card">
                <div class="ztrack-kpi-label">Téléchargements PDF</div>
                <div class="ztrack-kpi-value ztrack-kpi-value--green">{{ $link->downloads_count }}</div>
                <div class="ztrack-kpi-sub">CV / Pack téléchargé(s)</div>
            </div>
            <div class="ztrack-kpi-card">
                <div class="ztrack-kpi-label">Pages visitées sur le site</div>
                <div class="ztrack-kpi-value ztrack-kpi-value--blue">{{ $link->site_visits_count }}</div>
                <div class="ztrack-kpi-sub">Parcours portfolio</div>
            </div>
            <div class="ztrack-kpi-card">
                <div class="ztrack-kpi-label">Statut / Expiration</div>
                <div class="ztrack-kpi-value ztrack-kpi-value--sm">
                    <span class="ztrack-badge {{ $link->isAccessible() ? 'ztrack-badge--green' : ($link->isExpired() ? 'ztrack-badge--amber' : 'ztrack-badge--rose') }}">
                        {{ $link->statusLabel() }}
                    </span>
                </div>
                <div class="ztrack-kpi-sub">{{ $link->expires_at?->format('d/m/Y H:i') ?: 'Sans expiration' }}</div>
            </div>
        </div>

        <div class="ztrack-panel">
            <div class="ztrack-meta-title">{{ $link->label }}</div>
            <div class="ztrack-meta-line">
                CV : <strong>{{ $link->resume?->title }}</strong>
                @if ($link->recipient_name || $link->recipient_company)
                    · Destinataire : <strong>{{ implode(' — ', array_filter([$link->recipient_name, $link->recipient_company])) }}</strong>
                @endif
            </div>
            <div class="ztrack-url-box" style="margin-top: 0.75rem;">
                <code class="ztrack-code">{{ $link->publicUrl() }}</code>
                <a href="{{ $link->publicUrl() }}" target="_blank" rel="noopener" class="ztrack-url-link">
                    Ouvrir le lien
                </a>
            </div>
        </div>

        <div class="ztrack-panel">
            <h3 class="ztrack-panel-title">Chronologie du parcours recruteur ({{ $events->count() }})</h3>

            @if ($events->isEmpty())
                <p class="ztrack-empty">Aucune activité enregistrée pour ce lien.</p>
            @else
                <div class="ztrack-list">
                    @foreach ($events as $ev)
                        @php
                            $evMod = match ($ev->event_type) {
                                'cv_opened' => 'ztrack-badge--blue',
                                'pdf_downloaded', 'pack_downloaded', 'letter_downloaded' => 'ztrack-badge--green',
                                'cta_clicked' => 'ztrack-badge--indigo',
                                'contact_submitted' => 'ztrack-badge--amber',
                                default => 'ztrack-badge--slate',
                            };
                        @endphp
                        <div class="ztrack-row">
                            <div class="ztrack-row-main">
                                <span class="ztrack-badge {{ $evMod }}">
                                    {{ $ev->eventLabel() }}
                                </span>
                                <div class="ztrack-row-title">
                                    {{ $ev->page_title ?: $ev->path ?: '—' }}
                                    @if ($ev->path)
                                        <span class="ztrack-path">{{ $ev->path }}</span>
                                    @endif
                                </div>
                                <div class="ztrack-row-meta">
                                    {{ ucfirst((string) ($ev->device_type ?: 'desktop')) }} · {{ $ev->browser ?: 'Autre' }}
                                    @if ($ev->referrer)
                                        · Référent : {{ \Illuminate\Support\Str::limit($ev->referrer, 64) }}
                                    @endif
                                </div>
                            </div>
                            <div class="ztrack-row-time">
                                {{ $ev->created_at?->format('d/m/Y H:i:s') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
