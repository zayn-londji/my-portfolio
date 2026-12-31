@php
    /** @var \App\Models\Proposal $proposal */
    $questionsById = collect($proposal->normalizedQuestions())->keyBy('id');
@endphp

<div class="ztrack-stack">
    {{-- KPI Summary --}}
    <div class="ztrack-kpi-grid">
        <div class="ztrack-kpi-card">
            <div class="ztrack-kpi-label">Ouvertures client</div>
            <div class="ztrack-kpi-value">{{ $proposal->views_count }}</div>
            <div class="ztrack-kpi-sub">{{ $proposal->unique_views_count }} visiteur(s) unique(s)</div>
        </div>
        <div class="ztrack-kpi-card">
            <div class="ztrack-kpi-label">Téléchargements PDF</div>
            <div class="ztrack-kpi-value ztrack-kpi-value--blue">{{ $proposal->pdf_downloads_count }}</div>
            <div class="ztrack-kpi-sub">{{ $proposal->allow_pdf_download ? 'Actif' : 'Désactivé' }}</div>
        </div>
        <div class="ztrack-kpi-card">
            <div class="ztrack-kpi-label">Clics WhatsApp</div>
            <div class="ztrack-kpi-value ztrack-kpi-value--green">{{ $proposal->whatsapp_clicks_count }}</div>
            <div class="ztrack-kpi-sub">Depuis la page</div>
        </div>
        <div class="ztrack-kpi-card">
            <div class="ztrack-kpi-label">1re ouverture</div>
            <div class="ztrack-kpi-value ztrack-kpi-value--sm">
                {{ $proposal->first_opened_at?->format('d/m/Y H:i') ?? 'Pas encore ouverte' }}
            </div>
            <div class="ztrack-kpi-sub">
                Envoyée : {{ $proposal->sent_at?->format('d/m/Y H:i') ?? '—' }}
            </div>
        </div>
        <div class="ztrack-kpi-card">
            <div class="ztrack-kpi-label">Dernière activité</div>
            <div class="ztrack-kpi-value ztrack-kpi-value--sm">
                {{ $proposal->last_opened_at?->diffForHumans() ?? '—' }}
            </div>
            <div class="ztrack-kpi-sub">
                {{ $proposal->responses->count() }} réponse(s) cadrage
            </div>
        </div>
    </div>

    {{-- Submitted Questionnaire Responses --}}
    <div class="ztrack-panel">
        <h3 class="ztrack-panel-title">Réponses au cadrage client ({{ $proposal->responses->count() }})</h3>

        @if ($proposal->responses->isEmpty())
            <p class="ztrack-empty">Aucune réponse de cadrage soumise pour le moment.</p>
        @else
            <div class="ztrack-list">
                @foreach ($proposal->responses as $response)
                    <div class="ztrack-card">
                        <div class="ztrack-card-head">
                            <div class="ztrack-card-name">
                                {{ $response->respondent_name ?: $proposal->client_name }}
                            </div>
                            <div class="ztrack-url-box">
                                @if (filled($response->selected_budget_option))
                                    <span class="ztrack-badge ztrack-badge--blue">
                                        Option : {{ $response->selected_budget_option }}
                                    </span>
                                @endif
                                <span class="ztrack-row-time">{{ $response->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>

                        @if (is_array($response->selected_bricks) && count($response->selected_bricks) > 0)
                            <div class="ztrack-note-box">
                                <strong>Briques retenues :</strong> {{ implode(', ', $response->selected_bricks) }}
                            </div>
                        @endif

                        @foreach ((array) $response->answers as $qId => $answer)
                            @php
                                $qMeta = $questionsById->get($qId);
                                $qLabel = $answer['question'] ?? ($qMeta['question'] ?? $qId);
                                $status = $answer['status'] ?? null;
                                $text = trim((string) ($answer['text'] ?? $answer['note'] ?? ''));
                                $badgeMod = match ($status) {
                                    'oui' => 'ztrack-badge--green',
                                    'non' => 'ztrack-badge--rose',
                                    'a_verifier' => 'ztrack-badge--amber',
                                    default => 'ztrack-badge--slate',
                                };
                            @endphp
                            <div class="ztrack-answer">
                                <div class="ztrack-answer-head">
                                    <span>{{ $qLabel }}</span>
                                    @if ($status)
                                        <span class="ztrack-badge {{ $badgeMod }}">
                                            {{ \App\Models\ProposalResponse::statusLabel($status) }}
                                        </span>
                                    @endif
                                </div>
                                @if ($text !== '')
                                    <p class="ztrack-answer-note">{{ $text }}</p>
                                @endif
                            </div>
                        @endforeach

                        @if (filled($response->free_comment))
                            <div class="ztrack-note-box">
                                <strong>Commentaire libre :</strong> {{ $response->free_comment }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Activity Log --}}
    <div class="ztrack-panel">
        <h3 class="ztrack-panel-title">Historique d’activité (20 derniers événements)</h3>

        @if ($proposal->events->isEmpty())
            <p class="ztrack-empty">Aucun événement enregistré pour l’instant. (Les prévisualisations admin ne sont pas comptabilisées.)</p>
        @else
            <div class="ztrack-list">
                @foreach ($proposal->events->take(20) as $event)
                    @php
                        $evMod = match ($event->event_type) {
                            'opened' => 'ztrack-badge--blue',
                            'unlocked' => 'ztrack-badge--indigo',
                            'response_submitted', 'pdf_downloaded', 'whatsapp_clicked' => 'ztrack-badge--green',
                            'case_study_clicked' => 'ztrack-badge--amber',
                            'booking_clicked' => 'ztrack-badge--indigo',
                            default => 'ztrack-badge--slate',
                        };
                    @endphp
                    <div class="ztrack-row">
                        <div class="ztrack-row-main">
                            <span class="ztrack-badge {{ $evMod }}">{{ $event->eventLabel() }}</span>
                            <div class="ztrack-row-meta">
                                {{ ucfirst((string) ($event->device_type ?: 'inconnu')) }}
                                @if ($event->browser) · {{ $event->browser }} @endif
                            </div>
                        </div>
                        <span class="ztrack-row-time">{{ $event->created_at?->format('d/m/Y H:i') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
