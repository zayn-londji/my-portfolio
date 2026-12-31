@php
    /** @var \App\Models\Proposal $proposal */
    $clientLabel = $proposal->displayClientLabel();
    $highlights = array_values(array_filter((array) ($proposal->key_highlights ?? []), 'is_array'));
    $goals = \App\Models\Proposal::normalizeStringList($proposal->understood_goals ?? []);
    $beforePoints = \App\Models\Proposal::normalizeStringList($proposal->reframing_before_points ?? []);
    $afterPoints = \App\Models\Proposal::normalizeStringList($proposal->reframing_after_points ?? []);
    $bricks = array_values(array_filter((array) ($proposal->bricks ?? []), 'is_array'));
    $phases = array_values(array_filter((array) ($proposal->roadmap_phases ?? []), 'is_array'));
    $customProofs = array_values(array_filter((array) ($proposal->custom_proofs ?? []), 'is_array'));
    $caseStudies = $proposal->caseStudies ?? collect();
    $questions = $proposal->normalizedQuestions();
    $budgetOptions = array_values(array_filter((array) ($proposal->budget_options ?? []), 'is_array'));
    $authorBio = \App\Models\SiteSetting::authorBio($site ?? null);
    $siteName = ($site['site_name'] ?? '') ?: 'Zayn LONDJI';
    $contactEmail = ($site['contact_email'] ?? '') ?: 'hello@zaynlondji.com';
    $whatsappNumber = $proposal->resolvedWhatsappNumber();
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: {{ $fontFamily }}, sans-serif;
            color: #0d1118;
            font-size: 9.5pt;
            line-height: 1.48;
            background: #ffffff;
        }
        p { margin: 0 0 6pt 0; }
        h1, h2, h3, h4 { margin: 0; font-weight: bold; }
        .section {
            margin-top: 16pt;
        }
        .eyebrow {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #2563eb;
            margin-bottom: 3pt;
        }
        .section-title {
            font-size: 14.5pt;
            color: #0d1118;
            margin-bottom: 8pt;
        }
        .hero {
            background-color: #0d1118;
            color: #ffffff;
            border-radius: 10pt;
            padding: 18pt 20pt;
        }
        .card {
            border: 1px solid #e2e2d5;
            border-radius: 8pt;
            padding: 12pt 14pt;
            background-color: #ffffff;
            page-break-inside: avoid;
        }
        .card-cream {
            border: 1px solid #e2e2d5;
            border-radius: 8pt;
            padding: 11pt 13pt;
            background-color: #f5f5e9;
            page-break-inside: avoid;
        }
        .card-dark {
            background-color: #0d1118;
            color: #ffffff;
            border-radius: 8pt;
            padding: 12pt 14pt;
            page-break-inside: avoid;
        }
        .badge-blue {
            display: inline-block;
            background-color: #eff6ff;
            color: #1d4ed8;
            font-size: 7.5pt;
            font-weight: bold;
            padding: 2pt 7pt;
            border-radius: 10pt;
        }
        .badge-dark {
            display: inline-block;
            background-color: #1e293b;
            color: #93c5fd;
            font-size: 7.5pt;
            font-weight: bold;
            padding: 2pt 7pt;
            border-radius: 10pt;
        }
        .badge-rose {
            display: inline-block;
            background-color: #ffe4e6;
            color: #be123c;
            font-size: 7.5pt;
            font-weight: bold;
            padding: 2pt 7pt;
            border-radius: 10pt;
        }
        .muted {
            color: #475569;
        }
        .small {
            font-size: 8.2pt;
        }
        ul.clean {
            margin: 4pt 0 0 0;
            padding-left: 13pt;
        }
        ul.clean li {
            margin-bottom: 3pt;
        }
        .markdown p {
            margin-bottom: 6pt;
        }
        .markdown ul {
            margin: 4pt 0 6pt 14pt;
            padding: 0;
        }
        .markdown li {
            margin-bottom: 3pt;
        }
    </style>
</head>
<body>
    {{-- 1. HERO SOMBRE KORA --}}
    <div class="hero">
        <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:10pt;">
            <tr>
                <td align="left" style="font-size:15pt;font-weight:bold;color:#ffffff;">
                    ZL<span style="color:#60a5fa;">.</span>
                </td>
                <td align="right" style="font-size:7.5pt;color:#cbd5e1;">
                    @if (filled($proposal->sector))
                        <span class="badge-dark">{{ $proposal->sector }}</span>
                    @endif
                    @if ($proposal->expires_at)
                        &nbsp;&nbsp;Valide jusqu’au {{ $proposal->expires_at->format('d/m/Y') }}
                    @endif
                </td>
            </tr>
        </table>

        <div style="font-size:8.5pt;font-weight:bold;color:#93c5fd;margin-bottom:4pt;">
            Proposition stratégique préparée pour {{ $clientLabel }}
        </div>
        <h1 style="font-size:20pt;line-height:1.18;color:#ffffff;margin-bottom:6pt;">
            {{ $proposal->title }}
        </h1>
        @if (filled($proposal->hero_subtitle))
            <p style="font-size:9.8pt;color:#e2e8f0;margin-bottom:10pt;">
                {{ $proposal->hero_subtitle }}
            </p>
        @endif

        @if (filled($proposal->intro_message))
            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#171d29;border:1px solid #283347;border-radius:7pt;margin-top:6pt;">
                <tr>
                    @if ($authorAvatarPath)
                        <td width="46" valign="top" style="padding:10pt 0 10pt 10pt;">
                            <img src="{{ $authorAvatarPath }}" alt="Zayn LONDJI" style="width:36pt;height:36pt;border-radius:18pt;">
                        </td>
                    @endif
                    <td valign="top" style="padding:10pt 12pt;font-size:8.8pt;color:#f1f5f9;">
                        {!! nl2br(e($proposal->intro_message)) !!}
                        <div style="margin-top:5pt;font-size:7.6pt;color:#94a3b8;">
                            <strong>{{ $siteName }}</strong> · {{ $authorBio }}
                        </div>
                    </td>
                </tr>
            </table>
        @endif

        @if (count($highlights) > 0)
            <table width="100%" cellpadding="0" cellspacing="6" style="margin-top:8pt;margin-left:-6px;margin-right:-6px;">
                <tr>
                    @foreach (array_slice($highlights, 0, 3) as $h)
                        <td width="{{ (int) floor(100 / min(3, count($highlights))) }}%" style="background-color:#171d29;border:1px solid #283347;border-radius:6pt;padding:7pt 9pt;vertical-align:top;">
                            <div style="font-size:6.8pt;text-transform:uppercase;color:#94a3b8;font-weight:bold;">{{ $h['label'] ?? '' }}</div>
                            <div style="font-size:8.8pt;color:#ffffff;font-weight:bold;margin-top:2pt;">{{ $h['value'] ?? '' }}</div>
                        </td>
                    @endforeach
                </tr>
            </table>
        @endif
    </div>

    {{-- 2. CE QUE J'AI COMPRIS --}}
    @if (filled($proposal->understood_context) || count($goals) > 0)
        <div class="section card">
            <div class="eyebrow">Diagnostic rapide</div>
            <h2 class="section-title">Ce que j’ai compris de votre besoin</h2>
            @if (filled($proposal->understood_context))
                <div class="markdown muted" style="font-size:9.2pt;">
                    {!! $proposal->renderMarkdown($proposal->understood_context) !!}
                </div>
            @endif
            @if (count($goals) > 0)
                <div style="margin-top:8pt;padding-top:8pt;border-top:1px solid #ececdf;">
                    <div style="font-size:7.8pt;font-weight:bold;text-transform:uppercase;color:#64748b;margin-bottom:5pt;">
                        Objectifs prioritaires visés
                    </div>
                    <table width="100%" cellpadding="0" cellspacing="4">
                        @foreach (array_chunk($goals, 2) as $row)
                            <tr>
                                @foreach ($row as $goal)
                                    <td width="50%" valign="top" style="background-color:#f5f5e9;border-radius:6pt;padding:6pt 9pt;font-size:8.6pt;font-weight:bold;color:#0d1118;">
                                        <span style="color:#2563eb;">•</span> {{ $goal }}
                                    </td>
                                @endforeach
                                @if (count($row) === 1)
                                    <td width="50%"></td>
                                @endif
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- 3. RECADRAGE AVANT / APRES --}}
    @if ($proposal->show_reframing && (count($beforePoints) > 0 || count($afterPoints) > 0))
        <div class="section" style="page-break-inside:avoid;">
            <div class="eyebrow">La bonne méthode</div>
            <h2 class="section-title">{{ $proposal->reframing_title ?: 'Pourquoi poser les fondations avant d’accélérer' }}</h2>

            <table width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <td width="48.5%" valign="top" class="card">
                        <div style="margin-bottom:6pt;"><span class="badge-rose">Sans structure</span></div>
                        <h3 style="font-size:10.5pt;margin-bottom:6pt;color:#0d1118;">{{ $proposal->reframing_before_title ?: 'Approche réflexe' }}</h3>
                        <ul class="clean small muted">
                            @foreach ($beforePoints as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                    </td>
                    <td width="3%"></td>
                    <td width="48.5%" valign="top" class="card-dark">
                        <div style="margin-bottom:6pt;"><span style="display:inline-block;background-color:#2563eb;color:#ffffff;font-size:7.5pt;font-weight:bold;padding:2pt 7pt;border-radius:10pt;">Recommandé</span></div>
                        <h3 style="font-size:10.5pt;margin-bottom:6pt;color:#ffffff;">{{ $proposal->reframing_after_title ?: 'Approche structurée' }}</h3>
                        <ul class="clean small" style="color:#e2e8f0;">
                            @foreach ($afterPoints as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                    </td>
                </tr>
            </table>

            @if (filled($proposal->reframing_takeaway))
                <div style="margin-top:8pt;background-color:#eff6ff;border:1px solid #bfdbfe;border-radius:6pt;padding:8pt 11pt;font-size:8.8pt;color:#0d1118;">
                    <strong style="color:#2563eb;">À retenir :</strong> {{ $proposal->reframing_takeaway }}
                </div>
            @endif

            @if ($reframingImagePath)
                <div style="margin-top:8pt;text-align:center;">
                    <img src="{{ $reframingImagePath }}" alt="Schéma explicatif" style="max-width:100%;max-height:220pt;border-radius:6pt;border:1px solid #e2e2d5;">
                </div>
            @endif
        </div>
    @endif

    {{-- 4. BRIQUES D'OFFRES --}}
    @if (count($bricks) > 0)
        <div class="section">
            <div class="eyebrow">Plan d’action modulaire</div>
            <h2 class="section-title">Les briques recommandées pour votre projet</h2>

            @foreach ($bricks as $index => $brick)
                @php
                    $deliverables = \App\Models\Proposal::normalizeStringList($brick['deliverables'] ?? []);
                @endphp
                <div class="card" style="margin-bottom:9pt;">
                    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:5pt;">
                        <tr>
                            <td align="left">
                                <span style="display:inline-block;background-color:#0d1118;color:#ffffff;font-size:7.5pt;font-weight:bold;padding:2pt 6pt;border-radius:10pt;">
                                    {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                                </span>
                                @if (filled($brick['badge_label'] ?? null))
                                    &nbsp;<span class="badge-blue">{{ $brick['badge_label'] }}</span>
                                @endif
                            </td>
                            <td align="right" class="small muted">
                                @if (filled($brick['typical_duration'] ?? null))
                                    Délai indicatif : {{ $brick['typical_duration'] }}
                                @endif
                            </td>
                        </tr>
                    </table>

                    <h3 style="font-size:11.5pt;color:#0d1118;margin-bottom:7pt;">{{ $brick['title'] ?? 'Brique d’offre' }}</h3>

                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="{{ count($deliverables) > 0 ? '48%' : '100%' }}" valign="top">
                                <div style="font-size:7pt;font-weight:bold;text-transform:uppercase;color:#64748b;margin-bottom:3pt;">Pourquoi c’est important</div>
                                <div class="small muted">{{ $brick['why_it_matters'] ?? '' }}</div>
                            </td>
                            @if (count($deliverables) > 0)
                                <td width="4%"></td>
                                <td width="48%" valign="top">
                                    <div style="font-size:7pt;font-weight:bold;text-transform:uppercase;color:#64748b;margin-bottom:3pt;">Ce qui sera mis en place</div>
                                    <ul class="clean small muted">
                                        @foreach ($deliverables as $d)
                                            <li>{{ $d }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                            @endif
                        </tr>
                    </table>

                    @if (filled($brick['client_impact'] ?? null))
                        <div style="margin-top:8pt;background-color:#f5f5e9;border:1px solid #e2e2d5;border-radius:6pt;padding:7pt 10pt;">
                            <div style="font-size:6.8pt;font-weight:bold;text-transform:uppercase;color:#2563eb;margin-bottom:2pt;">Ce que ça change concrètement</div>
                            <div class="small" style="font-weight:bold;color:#0d1118;">{{ $brick['client_impact'] }}</div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- 5. ROADMAP --}}
    @if ($proposal->show_roadmap && count($phases) > 0)
        <div class="section card-dark">
            <div style="font-size:7.5pt;font-weight:bold;text-transform:uppercase;letter-spacing:0.12em;color:#60a5fa;margin-bottom:3pt;">Calendrier indicatif</div>
            <h2 style="font-size:14pt;color:#ffffff;margin-bottom:9pt;">{{ $proposal->roadmap_title ?: 'Feuille de route proposée' }}</h2>

            <table width="100%" cellpadding="0" cellspacing="0">
                @foreach ($phases as $index => $phase)
                    <tr>
                        <td width="28" valign="top" style="padding:4pt 0 8pt 0;">
                            <div style="width:20pt;height:20pt;line-height:20pt;text-align:center;border-radius:10pt;background-color:#2563eb;color:#ffffff;font-size:8.5pt;font-weight:bold;">
                                {{ $index + 1 }}
                            </div>
                        </td>
                        <td valign="top" style="padding:0 0 8pt 0;">
                            <div style="background-color:#171d29;border:1px solid #283347;border-radius:6pt;padding:8pt 10pt;">
                                <table width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td align="left" style="font-size:7.5pt;font-weight:bold;text-transform:uppercase;color:#93c5fd;">
                                            {{ $phase['phase'] ?? ('Phase '.($index + 1)) }}
                                        </td>
                                        <td align="right" style="font-size:7.5pt;color:#cbd5e1;">
                                            {{ $phase['duration'] ?? '' }}
                                        </td>
                                    </tr>
                                </table>
                                <div style="font-size:10pt;font-weight:bold;color:#ffffff;margin-top:2pt;">{{ $phase['title'] ?? '' }}</div>
                                @if (filled($phase['description'] ?? null))
                                    <div style="font-size:8.3pt;color:#cbd5e1;margin-top:2pt;">{{ $phase['description'] }}</div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    {{-- 6. PREUVES & ETUDES DE CAS --}}
    @if ($caseStudies->isNotEmpty() || count($customProofs) > 0)
        <div class="section">
            <div class="eyebrow">Preuves terrain</div>
            <h2 class="section-title">Projets similaires & réalisations concrètes</h2>

            @if ($caseStudies->isNotEmpty())
                <table width="100%" cellpadding="0" cellspacing="6" style="margin-left:-6px;margin-right:-6px;">
                    @foreach ($caseStudies->chunk(2) as $row)
                        <tr>
                            @foreach ($row as $cs)
                                @php
                                    $csImg = $caseStudyImages[$cs->id] ?? null;
                                    $metrics = array_slice((array) ($cs->metrics ?? []), 0, 2);
                                @endphp
                                <td width="50%" valign="top" class="card">
                                    @if ($csImg)
                                        <div style="margin-bottom:6pt;text-align:center;">
                                            <img src="{{ $csImg }}" alt="{{ $cs->client_name }}" style="width:100%;max-height:115pt;border-radius:5pt;">
                                        </div>
                                    @endif
                                    <div style="font-size:7pt;font-weight:bold;text-transform:uppercase;color:#2563eb;">{{ $cs->industry }}</div>
                                    <div style="font-size:10.5pt;font-weight:bold;color:#0d1118;margin-top:2pt;">{{ $cs->client_name }}</div>
                                    <div class="small muted" style="margin-top:3pt;">
                                        {{ $cs->pivot->relevance_note ?: \Illuminate\Support\Str::limit((string) $cs->summary, 140) }}
                                    </div>
                                    @if (count($metrics) > 0)
                                        <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:6pt;padding-top:5pt;border-top:1px solid #ececdf;">
                                            <tr>
                                                @foreach ($metrics as $m)
                                                    <td width="50%" valign="top">
                                                        <div style="font-size:9.5pt;font-weight:bold;color:#0d1118;">{{ $m['value'] ?? '' }}{{ $m['suffix'] ?? '' }}</div>
                                                        <div style="font-size:7pt;color:#64748b;">{{ \Illuminate\Support\Str::limit((string) ($m['label'] ?? ''), 48) }}</div>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        </table>
                                    @endif
                                </td>
                            @endforeach
                            @if ($row->count() === 1)
                                <td width="50%"></td>
                            @endif
                        </tr>
                    @endforeach
                </table>
            @endif

            @if (count($customProofs) > 0)
                <table width="100%" cellpadding="0" cellspacing="6" style="margin-top:4pt;margin-left:-6px;margin-right:-6px;">
                    @foreach (array_chunk($customProofs, 2) as $rowIndex => $row)
                        <tr>
                            @foreach ($row as $colIndex => $proof)
                                @php
                                    $pIndex = ($rowIndex * 2) + $colIndex;
                                    $pImg = $customProofImages[$pIndex] ?? null;
                                    $pCatLabel = \App\Models\ProposalProof::CATEGORIES[$proof['category'] ?? ''] ?? null;
                                    $pVideoUrl = trim((string) ($proof['video_url'] ?? ''));
                                    $pExtUrl = trim((string) ($proof['external_url'] ?? ''));
                                    $safeVideoUrl = \Illuminate\Support\Str::startsWith($pVideoUrl, ['http://', 'https://']) ? $pVideoUrl : null;
                                    $safeExtUrl = \Illuminate\Support\Str::startsWith($pExtUrl, ['http://', 'https://']) ? $pExtUrl : null;
                                @endphp
                                <td width="50%" valign="top" class="card">
                                    @if ($pImg)
                                        <div style="margin-bottom:6pt;text-align:center;">
                                            <img src="{{ $pImg }}" alt="{{ $proof['title'] ?? '' }}" style="max-width:100%;max-height:135pt;border-radius:5pt;">
                                        </div>
                                    @endif
                                    @if ($pCatLabel)
                                        <div style="font-size:6.8pt;font-weight:bold;text-transform:uppercase;color:#2563eb;margin-bottom:2pt;">{{ $pCatLabel }}</div>
                                    @endif
                                    @if (filled($proof['result_label'] ?? null))
                                        <div style="font-size:7.2pt;font-weight:bold;color:#047857;margin-bottom:2pt;">{{ $proof['result_label'] }}</div>
                                    @endif
                                    <div style="font-size:10pt;font-weight:bold;color:#0d1118;">{{ $proof['title'] ?? '' }}</div>
                                    @if (filled($proof['context'] ?? null))
                                        <div class="small muted" style="margin-top:2pt;">{{ $proof['context'] }}</div>
                                    @endif
                                    @if ($safeVideoUrl || $safeExtUrl)
                                        <div style="margin-top:5pt;font-size:7.5pt;">
                                            @if ($safeVideoUrl)
                                                <a href="{{ $safeVideoUrl }}" style="color:#2563eb;font-weight:bold;">Voir la vidéo</a>
                                            @endif
                                            @if ($safeVideoUrl && $safeExtUrl)
                                                &nbsp;·&nbsp;
                                            @endif
                                            @if ($safeExtUrl)
                                                <a href="{{ $safeExtUrl }}" style="color:#2563eb;font-weight:bold;">Consulter le lien</a>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                            @if (count($row) === 1)
                                <td width="50%"></td>
                            @endif
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
    @endif

    {{-- 7. OPTIONS BUDGETAIRES --}}
    @if ($proposal->show_budget && count($budgetOptions) > 0)
        <div class="section" style="page-break-inside:avoid;">
            <div class="eyebrow">Orientation budgétaire</div>
            <h2 class="section-title">{{ $proposal->budget_title ?: 'Options & orientation budgétaire' }}</h2>
            @if (filled($proposal->budget_disclaimer))
                <p class="small muted" style="margin-bottom:7pt;">{{ $proposal->budget_disclaimer }}</p>
            @endif

            <table width="100%" cellpadding="0" cellspacing="6" style="margin-left:-6px;margin-right:-6px;">
                <tr>
                    @foreach ($budgetOptions as $option)
                        @php
                            $isRec = filter_var($option['is_recommended'] ?? false, FILTER_VALIDATE_BOOLEAN);
                            $features = \App\Models\Proposal::normalizeStringList($option['features'] ?? []);
                        @endphp
                        <td width="{{ (int) floor(100 / count($budgetOptions)) }}%" valign="top" class="{{ $isRec ? 'card-dark' : 'card' }}">
                            @if ($isRec)
                                <div style="margin-bottom:5pt;"><span style="display:inline-block;background-color:#2563eb;color:#ffffff;font-size:7pt;font-weight:bold;padding:2pt 7pt;border-radius:10pt;text-transform:uppercase;">Recommandée</span></div>
                            @endif
                            <div style="font-size:10.5pt;font-weight:bold;color:{{ $isRec ? '#ffffff' : '#0d1118' }};">{{ $option['name'] ?? 'Option' }}</div>
                            @if (filled($option['tagline'] ?? null))
                                <div style="font-size:7.8pt;color:{{ $isRec ? '#cbd5e1' : '#64748b' }};margin-top:2pt;">{{ $option['tagline'] }}</div>
                            @endif
                            <div style="font-size:12.5pt;font-weight:bold;color:{{ $isRec ? '#93c5fd' : '#2563eb' }};margin-top:7pt;margin-bottom:7pt;">
                                {{ $proposal->formatAmount($option['price_xaf'] ?? null, $option['price_eur'] ?? null) }}
                            </div>
                            @if (count($features) > 0)
                                <ul class="clean small" style="color:{{ $isRec ? '#e2e8f0' : '#334155' }};">
                                    @foreach ($features as $f)
                                        <li>{{ $f }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                    @endforeach
                </tr>
            </table>
        </div>
    @endif

    {{-- 8. QUESTIONS DE CADRAGE & CONTACT --}}
    @if ($proposal->show_questions && count($questions) > 0)
        <div class="section card">
            <div class="eyebrow">Vérifications avant démarrage</div>
            <h2 class="section-title">{{ $proposal->questions_title ?: 'Questions de cadrage' }}</h2>
            <p class="small muted" style="margin-bottom:8pt;">
                Vous pouvez répondre directement en ligne depuis le lien interactif ou cocher ci-dessous :
            </p>
            <table width="100%" cellpadding="0" cellspacing="0">
                @foreach ($questions as $idx => $q)
                    <tr>
                        <td style="padding:6pt 0;border-bottom:1px solid #ececdf;">
                            <div style="font-size:8.8pt;font-weight:bold;color:#0d1118;">
                                {{ $idx + 1 }}. {{ $q['question'] }}
                            </div>
                            @if (filled($q['helper_text']))
                                <div style="font-size:7.5pt;color:#64748b;margin-top:1pt;">{{ $q['helper_text'] }}</div>
                            @endif
                            @if ($q['type'] === 'yes_no_unsure')
                                <div style="font-size:8pt;color:#334155;margin-top:3pt;">
                                    [ &nbsp; ] Oui &nbsp;&nbsp;&nbsp; [ &nbsp; ] Non &nbsp;&nbsp;&nbsp; [ &nbsp; ] À vérifier
                                </div>
                            @else
                                <div style="margin-top:5pt;border-bottom:1px dotted #94a3b8;height:14pt;"></div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="section card-cream">
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td valign="middle">
                    <div style="font-size:9.5pt;font-weight:bold;color:#0d1118;">Prochaine étape</div>
                    <div class="small muted" style="margin-top:2pt;">
                        Version interactive en ligne : <a href="{{ $proposal->publicUrl() }}" style="color:#2563eb;">{{ $proposal->publicUrl() }}</a>
                    </div>
                </td>
                <td align="right" valign="middle" class="small">
                    <strong>{{ $siteName }}</strong><br>
                    {{ $contactEmail }}
                    @if ($whatsappNumber)
                        <br>WhatsApp : +{{ $whatsappNumber }}
                    @endif
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
