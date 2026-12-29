@php
    $schema = $schema ?? app(\App\Services\Cv\CvSchemaService::class);
    $pairings = $schema->fontPairings();
    $fontPairing = $pairings[$design['font_pairing'] ?? 'jakarta-jakarta'] ?? $pairings['jakarta-jakarta'];
    $fontsUrl = $schema->googleFontsUrl($design['font_pairing'] ?? 'jakarta-jakarta');
    $shareLink = $shareLink ?? null;
    $coverLetter = $coverLetter ?? null;
    $featuredCaseStudies = $featuredCaseStudies ?? collect();
    $canDownload = $allowDownload ?? ($resume->share_allow_download ?? true);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale ?? 'fr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>{{ $basics['full_name'] ?: $resume->title }} — CV</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ $fontsUrl }}" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            background: #e5e5dc;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .cv-print-toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0d1118;
            color: #ffffff;
            padding: 10px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.18);
        }
        .cv-share-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 15px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            white-space: nowrap;
        }
        .cv-share-btn--primary { background: #2563eb; color: #fff; }
        .cv-share-btn--ghost { background: rgba(255,255,255,0.12); color: #fff; }
        .cv-welcome-wrap {
            max-width: 210mm;
            margin: 22px auto 0;
            padding: 0 16px;
        }
        .cv-welcome-card {
            background: #ffffff;
            border: 1px solid rgba(37, 99, 235, 0.18);
            border-left: 4px solid #2563eb;
            border-radius: 12px;
            padding: 14px 18px;
            color: #1f2937;
            font-size: 13px;
            line-height: 1.55;
            box-shadow: 0 8px 24px rgba(13, 17, 24, 0.06);
        }
        .cv-print-canvas {
            padding: 24px 16px 40px;
            display: flex;
            justify-content: center;
        }
        .cv-print-canvas .cv-sheet {
            box-shadow: 0 18px 50px rgba(13, 17, 24, 0.16);
        }
        .cv-bridge {
            background: #f5f5e9;
            border-top: 1px solid rgba(13, 17, 24, 0.08);
            padding: 44px 16px 64px;
        }
        .cv-bridge-inner {
            max-width: 960px;
            margin: 0 auto;
        }
        .cv-bridge-eyebrow {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #2563eb;
            margin: 0 0 6px;
        }
        .cv-bridge-title {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0d1118;
            margin: 0 0 8px;
        }
        .cv-bridge-sub {
            font-size: 14px;
            color: #52525b;
            margin: 0 0 24px;
            line-height: 1.55;
        }
        .cv-bridge-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .cv-bridge-card {
            background: #ffffff;
            border: 1px solid rgba(13, 17, 24, 0.08);
            border-radius: 16px;
            padding: 20px;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            gap: 8px;
            transition: border-color 0.15s ease, transform 0.15s ease;
        }
        .cv-bridge-card:hover {
            border-color: #2563eb;
            transform: translateY(-2px);
        }
        .cv-bridge-cat {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #2563eb;
        }
        .cv-bridge-card h3 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: #0d1118;
            line-height: 1.3;
        }
        .cv-bridge-card p {
            margin: 0;
            font-size: 12.5px;
            color: #52525b;
            line-height: 1.5;
        }
        .cv-bridge-card-cta {
            margin-top: auto;
            padding-top: 8px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            font-weight: 700;
            color: #0d1118;
        }
        .cv-bridge-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .cv-bridge-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 18px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }
        .cv-bridge-btn--dark { background: #0d1118; color: #ffffff; }
        .cv-bridge-btn--blue { background: #2563eb; color: #ffffff; }
        .cv-bridge-btn--light { background: #ffffff; color: #0d1118; border: 1px solid rgba(13, 17, 24, 0.14); }
        @media print {
            .cv-print-toolbar, .cv-welcome-wrap, .cv-bridge { display: none !important; }
            .cv-print-canvas { padding: 0; }
            .cv-print-canvas .cv-sheet { box-shadow: none; }
            body { background: #ffffff; }
        }
    </style>
    @include('cv.partials.styles', ['design' => $design, 'fontPairing' => $fontPairing])
</head>
<body>
    <div class="cv-print-toolbar">
        <div style="font-size:13px; min-width:0;">
            <strong style="color:#fff;">{{ $basics['full_name'] ?: $resume->title }}</strong>
            @if (filled($basics['headline'] ?? ''))
                <span style="color:rgba(255,255,255,0.65);"> &middot; {{ $basics['headline'] }}</span>
            @endif
        </div>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
            @if ($shareLink)
                <a href="{{ route('cv.share.go', ['token' => $token, 'target' => 'home']) }}" class="cv-share-btn cv-share-btn--ghost">
                    <span>Voir le portfolio</span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                </a>
            @endif
            @if ($canDownload)
                <button type="button" onclick="window.print()" class="cv-share-btn cv-share-btn--ghost">Imprimer</button>
                @if ($shareLink && $coverLetter)
                    <a href="{{ route('cv.share.pack-pdf', ['token' => $token]) }}" class="cv-share-btn cv-share-btn--ghost">Pack CV + Lettre</a>
                @endif
                <a href="{{ route('cv.share.pdf', ['token' => $token]) }}" class="cv-share-btn cv-share-btn--primary">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                    <span>Télécharger PDF</span>
                </a>
            @endif
        </div>
    </div>

    @if ($shareLink && (filled($shareLink->recipient_name) || filled($shareLink->welcome_note)))
        <div class="cv-welcome-wrap">
            <div class="cv-welcome-card">
                @if (filled($shareLink->recipient_name))
                    <div style="font-weight:700; color:#0d1118; margin-bottom: {{ filled($shareLink->welcome_note) ? '4px' : '0' }};">
                        Bonjour {{ $shareLink->recipient_name }}@if (filled($shareLink->recipient_company)) ({{ $shareLink->recipient_company }})@endif,
                    </div>
                @endif
                @if (filled($shareLink->welcome_note))
                    <div>{!! nl2br(e($shareLink->welcome_note)) !!}</div>
                @endif
            </div>
        </div>
    @endif

    <div class="cv-print-canvas">
        @include('cv.partials.document', [
            'basics' => $basics,
            'sections' => $sections,
            'design' => $design,
            'locale' => $locale,
            'template' => $template,
            'photoUrl' => $photoUrl,
            'schema' => $schema,
        ])
    </div>

    @if ($shareLink && $shareLink->show_portfolio_bridge)
        <section class="cv-bridge">
            <div class="cv-bridge-inner">
                <p class="cv-bridge-eyebrow">Aller plus loin</p>
                <h2 class="cv-bridge-title">Découvrir mes réalisations sur zaynlondji.com</h2>
                <p class="cv-bridge-sub">
                    Explorez mes études de cas détaillées, mes offres d’accompagnement ou échangeons directement sur votre besoin.
                </p>

                @if ($featuredCaseStudies->isNotEmpty())
                    <div class="cv-bridge-grid">
                        @foreach ($featuredCaseStudies as $cs)
                            <a href="{{ route('cv.share.go', ['token' => $token, 'target' => 'case-study', 'slug' => $cs->slug]) }}" class="cv-bridge-card">
                                <span class="cv-bridge-cat">{{ $cs->category ?: 'Étude de cas' }}</span>
                                <h3>{{ $cs->title }}</h3>
                                @if (filled($cs->summary))
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($cs->summary), 130) }}</p>
                                @endif
                                <span class="cv-bridge-card-cta">
                                    <span>Voir le projet</span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="cv-bridge-actions">
                    <a href="{{ route('cv.share.go', ['token' => $token, 'target' => 'contact']) }}" class="cv-bridge-btn cv-bridge-btn--blue">
                        <span>Prendre contact</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                    </a>
                    <a href="{{ route('cv.share.go', ['token' => $token, 'target' => 'case-studies']) }}" class="cv-bridge-btn cv-bridge-btn--dark">Toutes les études de cas</a>
                    <a href="{{ route('cv.share.go', ['token' => $token, 'target' => 'services']) }}" class="cv-bridge-btn cv-bridge-btn--light">Découvrir les services</a>
                    <a href="{{ route('cv.share.go', ['token' => $token, 'target' => 'about']) }}" class="cv-bridge-btn cv-bridge-btn--light">À propos</a>
                </div>
            </div>
        </section>
    @endif
</body>
</html>
