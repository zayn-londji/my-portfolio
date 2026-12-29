@php
    $schema = $schema ?? app(\App\Services\Cv\CvSchemaService::class);
    $pdfService = $pdfService ?? app(\App\Services\Cv\CvPdfExportService::class);
    $primary = $design['primary_color'] ?? '#0d1118';
    $accent = $design['accent_color'] ?? '#2563eb';
    $textColor = $design['text_color'] ?? '#1f2937';
    $mutedColor = $design['muted_color'] ?? '#5b6472';
    $ruleColor = $pdfService->mixHex($primary, '#ffffff', 0.82);
    $bodyFont = ($design['font_pairing'] ?? '') === 'merriweather-inter' ? 'dejavuserif' : 'dejavusans';
    $marginMm = max(12, min(24, (int) ($design['margin_mm'] ?? 16)));
    $marginTopMm = max(12, min(28, (int) ($design['margin_top_mm'] ?? 16)));
    $marginBottomMm = max(12, min(28, (int) ($design['margin_bottom_mm'] ?? 14)));
    $paragraphs = array_values(array_filter(
        preg_split('/\r?\n\s*\r?\n/', trim((string) ($letter->body ?? ''))) ?: [],
        fn (string $p): bool => trim($p) !== ''
    ));

    $contactParts = array_filter([
        $basics['email'] ?? '',
        $basics['phone'] ?? '',
        $basics['location'] ?? '',
        $schema->shortDisplayUrl($basics['website'] ?? ''),
    ]);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale ?? 'fr' }}">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: {{ $bodyFont }};
            font-size: 9.8pt;
            color: {{ $textColor }};
            line-height: 1.56;
            margin: 0;
            padding: 0;
        }
        a { color: inherit; text-decoration: none; }
    </style>
</head>
<body>
    {{-- Accent Top Rule matching CV --}}
    <div style="background-color: {{ $accent }}; height: 4pt; font-size: 1pt;">&nbsp;</div>

    <div style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm {{ $marginBottomMm }}mm {{ $marginMm }}mm;">
        {{-- Sender Header --}}
        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; border-bottom: 0.75pt solid {{ $ruleColor }};">
            <tr>
                <td valign="bottom" style="padding-bottom: 10pt;">
                    <div style="font-size: 19pt; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                    @if (filled($basics['headline'] ?? ''))
                        <div style="font-size: 9.8pt; font-weight: bold; color: {{ $accent }}; margin-top: 3pt;">{{ $basics['headline'] }}</div>
                    @endif
                </td>
                <td align="right" valign="bottom" style="padding-bottom: 10pt; font-size: 7.9pt; color: {{ $mutedColor }}; line-height: 1.45;">
                    @foreach ($contactParts as $cp)
                        <div>{{ $cp }}</div>
                    @endforeach
                </td>
            </tr>
        </table>

        <div style="height: 18pt; font-size: 1pt;">&nbsp;</div>

        {{-- Recipient & Date --}}
        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
            <tr>
                <td width="52%" valign="top" style="font-size: 8.8pt; color: {{ $mutedColor }};">
                    @if (filled($letter->location_date))
                        {{ $letter->location_date }}
                    @endif
                </td>
                <td width="48%" valign="top" style="font-size: 9pt; color: {{ $textColor }}; line-height: 1.45; border-left: 2pt solid {{ $ruleColor }}; padding-left: 10pt;">
                    @if (filled($letter->recipient_company))
                        <div style="font-weight: bold; color: {{ $primary }};">{{ $letter->recipient_company }}</div>
                    @endif
                    @if (filled($letter->recipient_name))
                        <div>{{ $letter->recipient_name }}</div>
                    @endif
                    @if (filled($letter->recipient_role))
                        <div style="color: {{ $mutedColor }};">{{ $letter->recipient_role }}</div>
                    @endif
                    @if (filled($letter->recipient_address))
                        <div style="color: {{ $mutedColor }};">{!! nl2br(e($letter->recipient_address)) !!}</div>
                    @endif
                </td>
            </tr>
        </table>

        <div style="height: 22pt; font-size: 1pt;">&nbsp;</div>

        {{-- Subject --}}
        @if (filled($letter->subject))
            <div style="font-size: 10pt; font-weight: bold; color: {{ $primary }}; padding: 6pt 10pt; background-color: #f8fafc; border-left: 3pt solid {{ $accent }}; margin-bottom: 18pt;">
                Objet : {{ $letter->subject }}
            </div>
        @endif

        {{-- Salutation --}}
        @if (filled($letter->salutation))
            <div style="margin-bottom: 12pt; font-size: 9.8pt; color: {{ $primary }};">{{ $letter->salutation }}</div>
        @endif

        {{-- Body Paragraphs --}}
        @foreach ($paragraphs as $p)
            <div style="margin-bottom: 11pt; font-size: 9.6pt; color: {{ $textColor }}; line-height: 1.62; text-align: justify;">
                {!! $schema->formatRichText($p) !!}
            </div>
        @endforeach

        {{-- Closing & Signature --}}
        @if (filled($letter->closing))
            <div style="margin-top: 14pt; font-size: 9.6pt; color: {{ $textColor }}; line-height: 1.55;">
                {{ $letter->closing }}
            </div>
        @endif

        <div style="margin-top: 22pt; font-size: 11pt; font-weight: bold; color: {{ $primary }};">
            {{ $letter->signature_name ?: ($basics['full_name'] ?? '') }}
        </div>
        @if (filled($basics['headline'] ?? ''))
            <div style="font-size: 8.3pt; color: {{ $accent }}; margin-top: 2pt;">{{ $basics['headline'] }}</div>
        @endif
    </div>
</body>
</html>
