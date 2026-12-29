@php
    $schema = $schema ?? app(\App\Services\Cv\CvSchemaService::class);
    $pdfService = $pdfService ?? app(\App\Services\Cv\CvPdfExportService::class);
    $templateKey = $schema->templateExists($template ?? 'timeline-ribbon') ? $template : 'timeline-ribbon';
    $templateMeta = $schema->templateMeta($templateKey);
    $ui = $schema->uiStrings($locale ?? 'fr');

    $primary = $design['primary_color'] ?? '#0f172a';
    $accent = $design['accent_color'] ?? '#2563eb';
    $textColor = $design['text_color'] ?? '#334155';
    $mutedColor = $design['muted_color'] ?? '#64748b';
    $sidebarBg = $design['sidebar_bg'] ?? '#f6f8fc';
    $sidebarW = max(24, min(40, (int) ($design['sidebar_width'] ?? 31)));
    $mainW = 100 - $sidebarW;
    $marginMm = max(6, min(24, (int) ($design['margin_mm'] ?? 14)));
    $marginTopMm = max(8, min(28, (int) ($design['margin_top_mm'] ?? 17)));
    $marginBottomMm = max(8, min(28, (int) ($design['margin_bottom_mm'] ?? 15)));
    $sectionGap = (int) ($design['section_gap'] ?? 20);
    $isDarkSidebar = $schema->isDarkColor($sidebarBg);
    $ruleColor = $pdfService->mixHex($primary, '#ffffff', 0.86);
    $ribbonBorderColor = $pdfService->mixHex($accent, '#ffffff', 0.65);
    $showPhoto = (bool) ($design['show_photo'] ?? true) && filled($photoPath ?? null);
    $showIcons = (bool) ($design['show_icons'] ?? true);
    $socialPlacement = in_array($design['social_links_placement'] ?? 'ribbon', ['ribbon', 'icons-only', 'sidebar'], true)
        ? $design['social_links_placement']
        : 'ribbon';
    $photoShape = $design['photo_shape'] ?? 'rounded';
    $photoRadius = $photoShape === 'circle' ? '999px' : ($photoShape === 'rounded' ? '6px' : '0px');

    $hFont = $headingFont ?? (($design['font_pairing'] ?? '') === 'merriweather-inter' ? 'dejavuserif' : 'dejavusans');
    $bFont = $bodyFont ?? 'dejavusans';
    $scale = max(0.84, min(1.18, ((int) ($design['font_size_scale'] ?? 100)) / 100));
    $lh = max(1.20, min(1.85, (float) ($design['line_height'] ?? 1.48)));
    $fs = static fn (float $pt): string => round($pt * $scale, 2).'pt';

    $enabledSections = array_values(array_filter($sections ?? [], fn ($s) => (bool) ($s['enabled'] ?? true)));
    $mainSections = array_values(array_filter($enabledSections, fn ($s) => ($s['column'] ?? 'main') !== 'sidebar'));
    $sidebarSections = array_values(array_filter($enabledSections, fn ($s) => ($s['column'] ?? 'main') === 'sidebar'));

    $summarySection = null;
    $bodyMainSections = $mainSections;
    if ($templateMeta['header_summary'] ?? false) {
        foreach ($mainSections as $idx => $sec) {
            if (($sec['type'] ?? '') === 'summary' && filled($sec['content'] ?? '')) {
                $summarySection = $sec;
                unset($bodyMainSections[$idx]);
                $bodyMainSections = array_values($bodyMainSections);
                break;
            }
        }
    }

    // Separate core contact info and social/website links for flexible placement
    $coreContactItems = [];
    if (filled($basics['email'] ?? '')) {
        $coreContactItems[] = ['icon' => 'mail', 'label' => $basics['email'], 'url' => 'mailto:'.$basics['email']];
    }
    if (filled($basics['phone'] ?? '')) {
        $coreContactItems[] = ['icon' => 'phone', 'label' => $basics['phone'], 'url' => 'tel:'.preg_replace('/\s+/', '', $basics['phone'])];
    }
    if (filled($basics['location'] ?? '')) {
        $coreContactItems[] = ['icon' => 'location', 'label' => $basics['location'], 'url' => null];
    }
    if (filled($basics['mobility'] ?? '')) {
        $coreContactItems[] = ['icon' => 'mobility', 'label' => $basics['mobility'], 'url' => null];
    }

    $socialContactItems = [];
    if ($wUrl = $schema->safeUrl($basics['website'] ?? '')) {
        $socialContactItems[] = ['icon' => 'globe', 'label' => $schema->shortDisplayUrl($basics['website']), 'url' => $wUrl];
    }
    foreach ($basics['links'] ?? [] as $lnk) {
        if ($lUrl = $schema->safeUrl($lnk['url'] ?? '')) {
            $socialContactItems[] = [
                'icon' => strtolower(trim((string) ($lnk['platform'] ?? 'link'))) ?: 'link',
                'label' => $lnk['label'] ?: $schema->shortDisplayUrl($lnk['url']),
                'url' => $lUrl,
            ];
        }
    }
    $contactItems = array_merge($coreContactItems, $socialContactItems);

    $sideContactColor = $isDarkSidebar ? '#e2e8f0' : $textColor;
    $sideTitleColor = $isDarkSidebar ? '#ffffff' : $primary;
    $sideRuleColor = $isDarkSidebar ? 'rgba(255,255,255,0.22)' : $ruleColor;
    $sideIconColor = $isDarkSidebar ? '#93c5fd' : $accent;

    // Split 2-column main & sidebar sections into page chunks on explicit page_break_before
    $splitByPageBreak = static function (array $list): array {
        $pages = [];
        $current = [];
        foreach ($list as $sec) {
            if (($sec['page_break_before'] ?? false) && count($current) > 0) {
                $pages[] = $current;
                $current = [];
            }
            $current[] = $sec;
        }
        if (count($current) > 0) {
            $pages[] = $current;
        }

        return count($pages) > 0 ? $pages : [[]];
    };
    $twoColMainPages = $splitByPageBreak($mainSections);
    $twoColBodyPages = $splitByPageBreak($bodyMainSections);
    $twoColSidePages = $splitByPageBreak($sidebarSections);
    $twoColBodyPageCount = max(count($twoColBodyPages), count($twoColSidePages));
    $twoColMainPageCount = max(count($twoColMainPages), count($twoColSidePages));

    // Continuous full-page SVG background for 2-column templates (repeats cleanly on Page 2+)
    $hasFullBg = in_array($templateKey, ['timeline-ribbon', 'modern-left', 'modern-right', 'tech-compact'], true);
    $bgSvgPath = null;
    if ($hasFullBg) {
        $x = $templateKey === 'modern-right' ? (100 - $sidebarW) : 0;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="1414" viewBox="0 0 100 100" preserveAspectRatio="none">'
            .'<rect x="0" y="0" width="100" height="100" fill="#ffffff"/>'
            .'<rect x="'.$x.'" y="0" width="'.$sidebarW.'" height="100" fill="'.$sidebarBg.'"/>'
            .'</svg>';
        $bgSvgPath = 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    $mPt = round($marginMm * 2.83465, 1);
    $topPt = round($marginTopMm * 2.83465, 1);
    $bottomPt = round($marginBottomMm * 2.83465, 1);
    $iconSz = round(8.3 * $scale, 1);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale ?? 'fr' }}">
<head>
    <meta charset="utf-8">
    <style>
        @if ($bgSvgPath)
            @page {
                background-image: url("{{ $bgSvgPath }}");
                background-image-resize: 6;
            }
        @endif
        body {
            font-family: {{ $bFont }};
            font-size: {{ $fs(8.4) }};
            color: {{ $textColor }};
            line-height: {{ $lh }};
            margin: 0;
            padding: 0;
        }
        a {
            color: inherit;
            text-decoration: none;
        }
        table {
            border-collapse: collapse;
        }
    </style>
</head>
<body>

@if ($templateKey === 'timeline-ribbon')
    {{-- 1. TIMELINE & BANDEAU (Header + Airy contact ribbon with SVG icons + Continuous 2-col body) --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #ffffff;">
        <tr>
            @if ($showPhoto)
                <td style="width: {{ $sidebarW }}%; background-color: {{ $sidebarBg }}; padding: 0; vertical-align: top;">
                    <img src="{{ $photoPath }}" style="width: 100%; display: block;" alt="">
                </td>
            @endif
            <td style="width: {{ $showPhoto ? $mainW : 100 }}%; padding: {{ $topPt }}pt {{ $mPt }}pt 16pt {{ $showPhoto ? '16pt' : $mPt.'pt' }}; vertical-align: middle;">
                <div style="font-family: {{ $hFont }}; font-size: {{ $fs(21.5) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-family: {{ $hFont }}; font-size: {{ $fs(10.0) }}; font-weight: bold; color: {{ $accent }}; margin-top: 4pt; line-height: 1.25;">{{ $basics['headline'] }}</div>
                @endif
                @if ($summarySection)
                    <div style="font-size: {{ $fs(8.35) }}; color: {{ $textColor }}; margin-top: 7.5pt; line-height: {{ round($lh + 0.04, 2) }};">{!! $schema->formatRichText($summarySection['content'] ?? '') !!}</div>
                @elseif (filled($basics['tagline'] ?? ''))
                    <div style="font-size: {{ $fs(8.25) }}; color: {{ $mutedColor }}; margin-top: 5pt;">{{ $basics['tagline'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #fafcff; border-top: 0.6pt solid {{ $ribbonBorderColor }}; border-bottom: 0.6pt solid {{ $ribbonBorderColor }};">
        <tr>
            <td align="center" style="padding: 7.5pt {{ $marginMm }}mm;">
                @php
                    $ribbonCore = $coreContactItems;
                    $ribbonSocial = $socialPlacement === 'ribbon' ? $socialContactItems : [];
                    $ribbonCombined = array_merge($ribbonCore, $ribbonSocial);
                @endphp
                <table align="center" cellpadding="0" cellspacing="0" style="border-collapse: collapse; margin: 0 auto;">
                    <tr>
                        @foreach ($ribbonCombined as $ci => $ct)
                            @if ($ci > 0)
                                <td valign="middle" style="font-size: {{ $fs(7.2) }}; color: #cbd5e1; padding: 0 9pt;">|</td>
                            @endif
                            @if ($showIcons)
                                <td valign="middle" style="padding-right: 3.5pt;">
                                    <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $accent) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt="">
                                </td>
                            @endif
                            <td valign="middle" style="font-size: {{ $fs(7.2) }}; color: {{ $primary }}; white-space: nowrap;">
                                @if ($ct['url'])<a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a>@else{{ $ct['label'] }}@endif
                            </td>
                        @endforeach
                        @if ($socialPlacement === 'icons-only' && count($socialContactItems) > 0)
                            @if (count($ribbonCombined) > 0)
                                <td valign="middle" style="font-size: {{ $fs(7.2) }}; color: #cbd5e1; padding: 0 9pt;">|</td>
                            @endif
                            @foreach ($socialContactItems as $si => $sct)
                                <td valign="middle" style="{{ $si > 0 ? 'padding-left: 6pt;' : '' }}">
                                    <a href="{{ $sct['url'] }}"><img src="{{ $pdfService->svgIconDataUri($sct['icon'], $accent) }}" style="width: {{ round($iconSz + 1.0, 1) }}pt; height: {{ round($iconSz + 1.0, 1) }}pt; display: block;" alt=""></a>
                                </td>
                            @endforeach
                        @endif
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @for ($pIdx = 0; $pIdx < $twoColBodyPageCount; $pIdx++)
        @php
            $pageSections = $twoColBodyPages[$pIdx] ?? [];
            $sidePageSections = $twoColSidePages[$pIdx] ?? [];
            $showSideSocials = ($pIdx === 0 && $socialPlacement === 'sidebar' && count($socialContactItems) > 0);
        @endphp
        @if ($pIdx > 0)
            <pagebreak />
        @endif
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="{{ $sidebarW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '15pt' }} 13pt {{ $bottomPt }}pt {{ $marginMm }}mm;">
                    @if ($showSideSocials)
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; page-break-after: avoid;">
                            <tr><td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.3) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $sideTitleColor }}; padding-bottom: 4.5pt; border-bottom: 0.75pt solid {{ $sideRuleColor }};">{{ $ui['social_links'] }}</td></tr>
                            <tr><td style="padding-top: 8pt; font-size: 0; line-height: 0;"></td></tr>
                        </table>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            @foreach ($socialContactItems as $si => $sct)
                                <tr>
                                    <td width="13" valign="middle" style="width: 13pt; padding-bottom: {{ $si === count($socialContactItems) - 1 ? '0' : '4.5pt' }};">
                                        <img src="{{ $pdfService->svgIconDataUri($sct['icon'], $sideIconColor) }}" style="width: {{ round($iconSz + 0.6, 1) }}pt; height: {{ round($iconSz + 0.6, 1) }}pt;" alt="">
                                    </td>
                                    <td valign="middle" style="font-size: {{ $fs(7.7) }}; color: {{ $sideContactColor }}; padding-bottom: {{ $si === count($socialContactItems) - 1 ? '0' : '4.5pt' }};">
                                        <a href="{{ $sct['url'] }}">{{ $sct['label'] }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', [
                                'section' => $section,
                                'isFirst' => (! $showSideSocials && $sIdx === 0),
                                'inSidebar' => true,
                                'isDark' => $isDarkSidebar,
                                'allowInlinePageBreak' => false,
                                'headingFont' => $hFont,
                                'fs' => $fs,
                            ])
                        @endforeach
                    @elseif (! $showSideSocials)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '15pt' }} {{ $marginMm }}mm {{ $bottomPt }}pt 18pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', [
                                'section' => $section,
                                'isFirst' => $mIdx === 0,
                                'useTimeline' => true,
                                'timelineVariant' => 'hollow',
                                'allowInlinePageBreak' => false,
                                'headingFont' => $hFont,
                                'fs' => $fs,
                            ])
                        @endforeach
                    @else
                        &nbsp;
                    @endif
                </td>
            </tr>
        </table>
    @endfor

@elseif ($templateKey === 'organic-timeline')
    {{-- 2. ÉDITORIAL TIMELINE --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: 0.75pt solid {{ $ruleColor }}; background-color: #fbfcfd;">
        <tr>
            @if ($showPhoto)
                <td width="110" valign="middle" style="padding: {{ $marginTopMm }}mm 0 10mm {{ $marginMm }}mm;">
                    <img src="{{ $photoPath }}" style="width: 28mm; height: 32mm; border-radius: {{ $photoRadius }}; border: 1pt solid #cbd5e1;" alt="">
                </td>
            @endif
            <td valign="middle" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm 10mm {{ $showPhoto ? '14pt' : $marginMm.'mm' }};">
                <div style="font-family: {{ $hFont }}; font-size: {{ $fs(21.5) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.06;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-family: {{ $hFont }}; font-size: {{ $fs(8.8) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1.2pt; color: {{ $mutedColor }}; margin-top: 4pt;">{{ $basics['headline'] }}</div>
                @endif
                @if ($summarySection)
                    <div style="font-size: {{ $fs(8.3) }}; color: {{ $textColor }}; margin-top: 7pt; line-height: {{ $lh }};">{!! $schema->formatRichText($summarySection['content'] ?? '') !!}</div>
                @endif
            </td>
        </tr>
    </table>

    @for ($pIdx = 0; $pIdx < $twoColBodyPageCount; $pIdx++)
        @php
            $pageSections = $twoColBodyPages[$pIdx] ?? [];
            $sidePageSections = $twoColSidePages[$pIdx] ?? [];
        @endphp
        @if ($pIdx > 0)
            <pagebreak />
        @endif
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="{{ $sidebarW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '15pt' }} 13pt {{ $bottomPt }}pt {{ $marginMm }}mm; border-right: 0.75pt solid {{ $ruleColor }};">
                    @if ($pIdx === 0)
                        <div style="font-family: {{ $hFont }}; font-size: {{ $fs(8.5) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9pt; color: {{ $primary }}; margin-bottom: 6pt;">{{ $ui['contact'] }}</div>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            @foreach ($contactItems as $ct)
                                <tr>
                                    @if ($showIcons)
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: 4pt;">
                                            <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $accent) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt;" alt="">
                                        </td>
                                    @endif
                                    <td valign="middle" style="font-size: {{ $fs(7.55) }}; color: {{ $mutedColor }}; padding-bottom: 4pt;">
                                        @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => false, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '15pt' }} {{ $marginMm }}mm {{ $bottomPt }}pt 18pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'useTimeline' => true, 'timelineVariant' => 'solid', 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs])
                        @endforeach
                    @else
                        &nbsp;
                    @endif
                </td>
            </tr>
        </table>
    @endfor

@elseif ($templateKey === 'harvard-ats')
    {{-- 3. HARVARD / ATS PURE --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: 1.2pt solid {{ $primary }};">
        <tr>
            <td align="{{ $showPhoto ? 'left' : 'center' }}" valign="middle" style="padding-bottom: 10pt;">
                <div style="font-family: {{ $hFont }}; font-size: {{ $fs(20.5) }}; font-weight: bold; color: {{ $primary }};">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-size: {{ $fs(9.5) }}; color: {{ $mutedColor }}; margin-top: 2.5pt;">{{ $basics['headline'] }}</div>
                @endif
                <div style="font-size: {{ $fs(7.6) }}; color: {{ $mutedColor }}; margin-top: 6pt;">
                    @foreach ($contactItems as $ci => $ct)
                        @if ($ci > 0) &nbsp;&nbsp;|&nbsp;&nbsp; @endif
                        <span style="white-space: nowrap;">@if ($showIcons)<img src="{{ $pdfService->svgIconDataUri($ct['icon'], $primary) }}" style="width: {{ round($iconSz - 0.5, 1) }}pt; height: {{ round($iconSz - 0.5, 1) }}pt; vertical-align: middle;" alt="">&nbsp;@endif@if ($ct['url'])<a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a>@else{{ $ct['label'] }}@endif</span>
                    @endforeach
                </div>
            </td>
            @if ($showPhoto)
                <td width="76" align="right" valign="middle" style="padding-bottom: 10pt;">
                    <img src="{{ $photoPath }}" style="width: 20mm; height: 22mm; border: 0.75pt solid #cbd5e1;" alt="">
                </td>
            @endif
        </tr>
    </table>
    <table width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding-top: {{ round($sectionGap * 0.85, 1) }}pt; font-size: 0; line-height: 0;"></td></tr></table>

    @foreach ($enabledSections as $sIdx => $section)
        @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $sIdx === 0, 'headingFont' => $hFont, 'fs' => $fs])
    @endforeach

@elseif ($templateKey === 'executive')
    {{-- 4. EXECUTIVE DIRIGEANT --}}
    <div style="background-color: {{ $accent }}; height: 4pt; font-size: 0; line-height: 0;"></div>
    <table width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td valign="middle" style="padding: {{ $marginTopMm }}mm {{ $showPhoto ? '12pt' : $marginMm.'mm' }} 9pt {{ $marginMm }}mm;">
                <div style="font-family: {{ $hFont }}; font-size: {{ $fs(21.5) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.06;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-family: {{ $hFont }}; font-size: {{ $fs(10.0) }}; font-weight: bold; color: {{ $accent }}; margin-top: 3pt;">{{ $basics['headline'] }}</div>
                @endif
                @if (filled($basics['tagline'] ?? ''))
                    <div style="font-size: {{ $fs(8.1) }}; color: {{ $mutedColor }}; margin-top: 3pt;">{{ $basics['tagline'] }}</div>
                @endif
            </td>
            @if ($showPhoto)
                <td width="95" align="right" valign="middle" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm 9pt 0;">
                    <img src="{{ $photoPath }}" style="width: 21mm; height: 23mm; border: 0.75pt solid #cbd5e1;" alt="">
                </td>
            @endif
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" style="border-top: 0.6pt solid {{ $ruleColor }}; border-bottom: 0.6pt solid {{ $ruleColor }}; background-color: #f8fafc;">
        <tr>
            <td style="padding: 6.5pt {{ $marginMm }}mm; font-size: {{ $fs(7.2) }}; color: {{ $mutedColor }};">
                @foreach ($contactItems as $ci => $ct)
                    @if ($ci > 0) <span style="color: #cbd5e1;">&nbsp;&nbsp;|&nbsp;&nbsp;</span> @endif
                    <span style="white-space: nowrap;">@if ($showIcons)<img src="{{ $pdfService->svgIconDataUri($ct['icon'], $accent) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; vertical-align: middle;" alt="">&nbsp;@endif@if ($ct['url'])<a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a>@else{{ $ct['label'] }}@endif</span>
                @endforeach
            </td>
        </tr>
    </table>

    @php
        $kpis = array_values(array_filter($basics['kpis'] ?? [], fn ($k) => filled($k['value'] ?? '') || filled($k['label'] ?? '')));
    @endphp
    @if (count($kpis) > 0)
        <div style="padding: 12pt {{ $marginMm }}mm 0 {{ $marginMm }}mm;">
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: separate; border-spacing: 6pt 0;">
                <tr>
                    @foreach (array_slice($kpis, 0, 4) as $kpi)
                        <td style="background-color: #f8fafc; border: 0.6pt solid #e2e8f0; border-left: 2.5pt solid {{ $accent }}; padding: 6pt 9pt;">
                            <div style="font-family: {{ $hFont }}; font-size: {{ $fs(11) }}; font-weight: bold; color: {{ $primary }};">{{ $kpi['value'] }}</div>
                            <div style="font-size: {{ $fs(6.9) }}; color: {{ $mutedColor }}; margin-top: 1.5pt;">{{ $kpi['label'] }}</div>
                        </td>
                    @endforeach
                </tr>
            </table>
        </div>
    @endif

    <div style="padding: 14pt {{ $marginMm }}mm {{ $marginBottomMm }}mm {{ $marginMm }}mm;">
        @foreach ($enabledSections as $sIdx => $section)
            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $sIdx === 0, 'headingFont' => $hFont, 'fs' => $fs])
        @endforeach
    </div>

@elseif ($templateKey === 'modern-left')
    {{-- 5. MODERN SPLIT LEFT --}}
    @for ($pIdx = 0; $pIdx < $twoColMainPageCount; $pIdx++)
        @php
            $pageSections = $twoColMainPages[$pIdx] ?? [];
            $sidePageSections = $twoColSidePages[$pIdx] ?? [];
        @endphp
        @if ($pIdx > 0)
            <pagebreak />
        @endif
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="{{ $sidebarW }}%" valign="top" style="padding: {{ $marginTopMm }}mm 13pt {{ $marginBottomMm }}mm {{ $marginMm }}mm;">
                    @if ($pIdx === 0)
                        @if ($showPhoto)
                            <div style="text-align: center; margin-bottom: 13pt;">
                                <img src="{{ $photoPath }}" style="width: 26mm; height: 26mm; border-radius: {{ $photoRadius }}; border: 2pt solid {{ $isDarkSidebar ? '#334155' : '#cbd5e1' }};" alt="">
                            </div>
                        @endif
                        <div style="font-family: {{ $hFont }}; font-size: {{ $fs(8.2) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $sideTitleColor }}; border-bottom: 0.75pt solid {{ $sideRuleColor }}; padding-bottom: 4pt; margin-bottom: 7.5pt;">{{ $ui['contact'] }}</div>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            @foreach ($contactItems as $ct)
                                <tr>
                                    @if ($showIcons)
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: 4pt;">
                                            <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $sideIconColor) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt;" alt="">
                                        </td>
                                    @endif
                                    <td valign="middle" style="font-size: {{ $fs(7.5) }}; color: {{ $sideContactColor }}; padding-bottom: 4pt;">
                                        @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm {{ $marginBottomMm }}mm 18pt;">
                    @if ($pIdx === 0)
                        <div style="border-bottom: 1.5pt solid {{ $accent }}; padding-bottom: 10pt; margin-bottom: {{ round($sectionGap * 0.85) }}pt;">
                            <div style="font-family: {{ $hFont }}; font-size: {{ $fs(20) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                            @if (filled($basics['headline'] ?? ''))
                                <div style="font-family: {{ $hFont }}; font-size: {{ $fs(9.8) }}; font-weight: bold; color: {{ $accent }}; margin-top: 3pt;">{{ $basics['headline'] }}</div>
                            @endif
                            @if (filled($basics['tagline'] ?? ''))
                                <div style="font-size: {{ $fs(8.0) }}; color: {{ $mutedColor }}; margin-top: 3pt;">{{ $basics['tagline'] }}</div>
                            @endif
                        </div>
                    @endif

                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
            </tr>
        </table>
    @endfor

@elseif ($templateKey === 'modern-right')
    {{-- 6. MODERN SPLIT RIGHT --}}
    @for ($pIdx = 0; $pIdx < $twoColMainPageCount; $pIdx++)
        @php
            $pageSections = $twoColMainPages[$pIdx] ?? [];
            $sidePageSections = $twoColSidePages[$pIdx] ?? [];
        @endphp
        @if ($pIdx > 0)
            <pagebreak />
        @endif
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $marginTopMm }}mm 18pt {{ $marginBottomMm }}mm {{ $marginMm }}mm;">
                    @if ($pIdx === 0)
                        <div style="border-bottom: 1.5pt solid {{ $primary }}; padding-bottom: 10pt; margin-bottom: {{ round($sectionGap * 0.85) }}pt;">
                            <div style="font-family: {{ $hFont }}; font-size: {{ $fs(20) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                            @if (filled($basics['headline'] ?? ''))
                                <div style="font-family: {{ $hFont }}; font-size: {{ $fs(9.8) }}; font-weight: bold; color: {{ $accent }}; margin-top: 3pt;">{{ $basics['headline'] }}</div>
                            @endif
                            @if (filled($basics['tagline'] ?? ''))
                                <div style="font-size: {{ $fs(8.0) }}; color: {{ $mutedColor }}; margin-top: 3pt;">{{ $basics['tagline'] }}</div>
                            @endif
                        </div>
                    @endif

                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $sidebarW }}%" valign="top" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm {{ $marginBottomMm }}mm 13pt; border-left: 0.75pt solid {{ $ruleColor }};">
                    @if ($pIdx === 0)
                        @if ($showPhoto)
                            <div style="text-align: center; margin-bottom: 13pt;">
                                <img src="{{ $photoPath }}" style="width: 26mm; height: 26mm; border-radius: {{ $photoRadius }}; border: 2pt solid #cbd5e1;" alt="">
                            </div>
                        @endif
                        <div style="font-family: {{ $hFont }}; font-size: {{ $fs(8.2) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $sideTitleColor }}; border-bottom: 0.75pt solid {{ $sideRuleColor }}; padding-bottom: 4pt; margin-bottom: 7.5pt;">{{ $ui['contact'] }}</div>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            @foreach ($contactItems as $ct)
                                <tr>
                                    @if ($showIcons)
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: 4pt;">
                                            <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $sideIconColor) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt;" alt="">
                                        </td>
                                    @endif
                                    <td valign="middle" style="font-size: {{ $fs(7.5) }}; color: {{ $sideContactColor }}; padding-bottom: 4pt;">
                                        @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
            </tr>
        </table>
    @endfor

@elseif ($templateKey === 'swiss-grid')
    {{-- 7. SWISS GRID MINIMAL --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: 1.5pt solid {{ $primary }};">
        <tr>
            <td width="28%" valign="bottom" style="padding-bottom: 12pt; padding-right: 12pt;">
                @if ($showPhoto)
                    <img src="{{ $photoPath }}" style="width: 19mm; height: 21mm; margin-bottom: 6pt; border: 0.6pt solid #d4d4d8;" alt="">
                @endif
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    @foreach ($contactItems as $ct)
                        <tr>
                            @if ($showIcons)
                                <td width="12" valign="middle" style="width: 12pt; padding-bottom: 2.5pt;">
                                    <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $primary) }}" style="width: {{ round($iconSz - 0.6, 1) }}pt; height: {{ round($iconSz - 0.6, 1) }}pt;" alt="">
                                </td>
                            @endif
                            <td valign="middle" style="font-size: {{ $fs(7.2) }}; color: {{ $mutedColor }}; padding-bottom: 2.5pt;">
                                @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            </td>
            <td width="72%" valign="bottom" style="padding-bottom: 12pt;">
                <div style="font-family: {{ $hFont }}; font-size: {{ $fs(22) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.02;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-family: {{ $hFont }}; font-size: {{ $fs(9.8) }}; font-weight: bold; color: {{ $accent }}; margin-top: 4pt;">{{ $basics['headline'] }}</div>
                @endif
                @if (filled($basics['tagline'] ?? ''))
                    <div style="font-size: {{ $fs(8.0) }}; color: {{ $mutedColor }}; margin-top: 3pt;">{{ $basics['tagline'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    @foreach ($enabledSections as $sIdx => $section)
        @php
            $sItems = array_values(array_filter($section['items'] ?? [], fn ($it) => (bool) ($it['enabled'] ?? true)));
            $hasContent = $section['type'] === 'summary' ? filled($section['content'] ?? '') : (filled($section['content'] ?? '') || count($sItems) > 0);
            $pageBreak = (bool) ($section['page_break_before'] ?? false);
        @endphp
        @if ($hasContent)
            @if ($pageBreak)
                <pagebreak />
            @endif
            <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: {{ $sIdx === count($enabledSections) - 1 ? 'none' : '0.7pt solid #d4d4d8' }};">
                <tr>
                    <td width="28%" valign="top" style="font-family: {{ $hFont }}; padding: {{ round($sectionGap * 0.72) }}pt 12pt {{ round($sectionGap * 0.68) }}pt 0; font-size: {{ $fs(7.4) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $primary }};">
                        {{ $section['title'] }}
                    </td>
                    <td width="72%" valign="top" style="padding: {{ round($sectionGap * 0.72) }}pt 0 {{ round($sectionGap * 0.68) }}pt 0;">
                        @include('cv.mpdf.section', ['section' => array_merge($section, ['page_break_before' => false]), 'isFirst' => true, 'hideHeading' => true, 'headingFont' => $hFont, 'fs' => $fs])
                    </td>
                </tr>
            </table>
        @endif
    @endforeach

@elseif ($templateKey === 'kora-editorial')
    {{-- 8. KORA EDITORIAL --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: {{ $primary }};">
        <tr>
            <td valign="middle" style="padding: 15pt 18pt;">
                <div style="font-size: {{ $fs(6.8) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1.2pt; color: #93c5fd; margin-bottom: 4pt;">{{ $ui['profile'] }}</div>
                <div style="font-family: {{ $hFont }}; font-size: {{ $fs(19.5) }}; font-weight: bold; color: #ffffff; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-family: {{ $hFont }}; font-size: {{ $fs(9.5) }}; font-weight: bold; color: #60a5fa; margin-top: 3pt;">{{ $basics['headline'] }}</div>
                @endif
                @if (filled($basics['tagline'] ?? ''))
                    <div style="font-size: {{ $fs(7.8) }}; color: #cbd5e1; margin-top: 3pt;">{{ $basics['tagline'] }}</div>
                @endif
            </td>
            @if ($showPhoto)
                <td width="82" align="right" valign="middle" style="padding: 12pt 14pt 12pt 0;">
                    <img src="{{ $photoPath }}" style="width: 21mm; height: 22mm; border-radius: 6px; border: 1.5pt solid #334155;" alt="">
                </td>
            @endif
        </tr>
    </table>
    <table width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding-top: 10pt; font-size: 0; line-height: 0;"></td></tr></table>

    @for ($pIdx = 0; $pIdx < $twoColMainPageCount; $pIdx++)
        @php
            $pageSections = $twoColMainPages[$pIdx] ?? [];
            $sidePageSections = $twoColSidePages[$pIdx] ?? [];
            $hasSideCard = $pIdx === 0 || count($sidePageSections) > 0;
        @endphp
        @if ($pIdx > 0)
            <pagebreak />
        @endif
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="{{ $sidebarW }}%" valign="top" style="background-color: {{ $hasSideCard ? $sidebarBg : 'transparent' }}; border: {{ $hasSideCard ? '0.6pt solid #e5e5da' : 'none' }}; padding: 13pt 12pt;">
                    @if ($pIdx === 0)
                        <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 7pt;">
                            <tr>
                                <td width="3" style="width: 3pt; background-color: {{ $accent }}; font-size: 0; line-height: 0;"></td>
                                <td width="7" style="width: 7pt; font-size: 0; line-height: 0;"></td>
                                <td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.2) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9pt; color: {{ $sideTitleColor }};">{{ $ui['contact'] }}</td>
                            </tr>
                        </table>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            @foreach ($contactItems as $ct)
                                <tr>
                                    @if ($showIcons)
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: 3.5pt;">
                                            <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $sideIconColor) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt;" alt="">
                                        </td>
                                    @endif
                                    <td valign="middle" style="font-size: {{ $fs(7.4) }}; color: {{ $sideContactColor }}; padding-bottom: 3.5pt;">
                                        @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="3%" style="font-size: 0; line-height: 0;"></td>
                <td width="{{ $mainW - 3 }}%" valign="top" style="background-color: #ffffff; border: 0.6pt solid #e5e7eb; padding: 13pt 15pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs])
                        @endforeach
                    @else
                        &nbsp;
                    @endif
                </td>
            </tr>
        </table>
    @endfor

@else
    {{-- 9. TECH / PRODUCT COMPACT --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: {{ $primary }}; border-bottom: 2.5pt solid {{ $accent }};">
        <tr>
            <td valign="middle" style="padding: {{ $marginTopMm }}mm 12pt 11pt {{ $marginMm }}mm;">
                <div style="font-family: {{ $hFont }}; font-size: {{ $fs(17.5) }}; font-weight: bold; color: #ffffff;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-size: {{ $fs(9) }}; color: #a5b4fc; margin-top: 2pt;">{{ $basics['headline'] }}</div>
                @endif
            </td>
            <td align="right" valign="middle" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm 11pt 8pt; font-size: {{ $fs(7.4) }}; color: #e2e8f0; line-height: 1.5;">
                @if (filled($basics['email'] ?? '')) <div>{{ $basics['email'] }}</div> @endif
                @if (filled($basics['phone'] ?? '')) <div>{{ $basics['phone'] }}</div> @endif
                @if (filled($basics['location'] ?? '')) <div>{{ $basics['location'] }}</div> @endif
            </td>
        </tr>
    </table>

    @for ($pIdx = 0; $pIdx < $twoColMainPageCount; $pIdx++)
        @php
            $pageSections = $twoColMainPages[$pIdx] ?? [];
            $sidePageSections = $twoColSidePages[$pIdx] ?? [];
        @endphp
        @if ($pIdx > 0)
            <pagebreak />
        @endif
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="{{ $sidebarW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '13pt' }} 12pt {{ $bottomPt }}pt {{ $marginMm }}mm; border-right: 0.6pt solid {{ $ruleColor }};">
                    @if ($pIdx === 0)
                        @if ($showPhoto)
                            <div style="margin-bottom: 10pt;">
                                <img src="{{ $photoPath }}" style="width: 20mm; height: 22mm;" alt="">
                            </div>
                        @endif
                        @if (count($socialContactItems) > 0 || filled($basics['mobility'] ?? ''))
                            <div style="font-family: {{ $hFont }}; font-size: {{ $fs(8.0) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9pt; color: {{ $sideTitleColor }}; border-bottom: 0.7pt solid {{ $sideRuleColor }}; padding-bottom: 3.5pt; margin-bottom: 6pt;">{{ $ui['social_links'] }}</div>
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                @if (filled($basics['mobility'] ?? ''))
                                    <tr>
                                        @if ($showIcons)<td width="12" style="width: 12pt; padding-bottom: 3pt;"><img src="{{ $pdfService->svgIconDataUri('mobility', $sideIconColor) }}" style="width: {{ round($iconSz - 0.5, 1) }}pt; height: {{ round($iconSz - 0.5, 1) }}pt;" alt=""></td>@endif
                                        <td style="font-size: {{ $fs(7.3) }}; color: {{ $sideContactColor }}; padding-bottom: 3pt;">{{ $basics['mobility'] }}</td>
                                    </tr>
                                @endif
                                @foreach ($socialContactItems as $sct)
                                    <tr>
                                        @if ($showIcons)<td width="12" style="width: 12pt; padding-bottom: 3pt;"><img src="{{ $pdfService->svgIconDataUri($sct['icon'], $sideIconColor) }}" style="width: {{ round($iconSz - 0.5, 1) }}pt; height: {{ round($iconSz - 0.5, 1) }}pt;" alt=""></td>@endif
                                        <td style="font-size: {{ $fs(7.3) }}; color: {{ $sideContactColor }}; padding-bottom: 3pt;"><a href="{{ $sct['url'] }}">{{ $sct['label'] }}</a></td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '13pt' }} {{ $marginMm }}mm {{ $bottomPt }}pt 16pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
            </tr>
        </table>
    @endfor
@endif

</body>
</html>
