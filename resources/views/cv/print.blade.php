@php
    $schema = $schema ?? app(\App\Services\Cv\CvSchemaService::class);
    $pairings = $schema->fontPairings();
    $fontPairing = $pairings[$design['font_pairing'] ?? 'jakarta-jakarta'] ?? $pairings['jakarta-jakarta'];
    $fontsUrl = $schema->googleFontsUrl($design['font_pairing'] ?? 'jakarta-jakarta');
    $formatLabel = ($design['page_format'] ?? 'A4') === 'letter' ? 'US Letter (8.5 × 11 in)' : 'A4 (210 × 297 mm)';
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
        .cv-print-toolbar a,
        .cv-print-toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }
        .cv-btn-primary {
            background: #2563eb;
            color: #ffffff;
        }
        .cv-btn-primary:hover {
            background: #1d4ed8;
        }
        .cv-btn-ghost {
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }
        .cv-btn-ghost:hover {
            background: rgba(255, 255, 255, 0.18);
        }
        .cv-print-canvas {
            padding: 28px 16px 60px;
            display: flex;
            justify-content: center;
        }
        .cv-print-canvas .cv-sheet {
            box-shadow: 0 18px 50px rgba(13, 17, 24, 0.16);
        }
    </style>
    @include('cv.partials.styles', ['design' => $design, 'fontPairing' => $fontPairing])
</head>
<body>
    @if ($showToolbar ?? true)
        <div class="cv-print-toolbar">
            <div style="display:flex; align-items:center; gap:12px;">
                <a href="{{ route('cv.studio', $resume) }}" class="cv-btn-ghost">Retour au Studio</a>
                <span style="font-size:12px; color:rgba(255,255,255,0.75);">
                    <strong style="color:#fff;">{{ $resume->title }}</strong> · Format {{ $formatLabel }}
                </span>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:11px; color:rgba(255,255,255,0.58);">Astuce : activez « Graphiques d’arrière-plan » et marges « Aucune »</span>
                <button type="button" onclick="window.print()" class="cv-btn-primary">Imprimer / Enregistrer PDF</button>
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

    @if ($autoPrint ?? false)
        <script>
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 350);
            });
        </script>
    @endif
</body>
</html>
