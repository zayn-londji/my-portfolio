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
    $summaryLh = max(1.20, min(2.00, (float) ($design['summary_line_height'] ?? 1.62)));
    $headerGapPt = max(3, min(20, (int) ($design['header_gap'] ?? 9)));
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
    $singleColSections = array_map(
        fn ($s) => ($s['column'] ?? 'main') === 'sidebar' ? array_merge($s, ['page_break_before' => false]) : $s,
        $enabledSections
    );
    $execPages = $splitByPageBreak($singleColSections);

    // Continuous full-page SVG background for 2-column & Kora cream templates (repeats cleanly on Page 2+)
    $hasFullBg = in_array($templateKey, ['timeline-ribbon', 'modern-left', 'modern-right', 'tech-compact'], true);
    $bgSvgPath = null;
    if ($hasFullBg) {
        $x = $templateKey === 'modern-right' ? (100 - $sidebarW) : 0;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="1414" viewBox="0 0 100 100" preserveAspectRatio="none">'
            .'<rect x="0" y="0" width="100" height="100" fill="#ffffff"/>'
            .'<rect x="'.$x.'" y="0" width="'.$sidebarW.'" height="100" fill="'.$sidebarBg.'"/>'
            .'</svg>';
        $bgSvgPath = 'data:image/svg+xml;base64,'.base64_encode($svg);
    } elseif ($templateKey === 'kora-editorial') {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="1414" viewBox="0 0 100 100" preserveAspectRatio="none">'
            .'<rect x="0" y="0" width="100" height="100" fill="#f5f5e9"/>'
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
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td style="font-family: {{ $hFont }}; font-size: {{ $fs(21.5) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</td>
                    </tr>
                    @if (filled($basics['headline'] ?? ''))
                        <tr>
                            <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-family: {{ $hFont }}; font-size: {{ $fs(10.0) }}; font-weight: bold; color: {{ $accent }}; line-height: 1.28;">{{ $basics['headline'] }}</td>
                        </tr>
                    @endif
                    @if ($summarySection)
                        <tr>
                            <td style="padding-top: {{ $headerGapPt }}pt; font-size: {{ $fs(8.35) }}; color: {{ $textColor }}; line-height: {{ $summaryLh }};">{!! $schema->formatRichText($summarySection['content'] ?? '') !!}</td>
                        </tr>
                    @elseif (filled($basics['tagline'] ?? ''))
                        <tr>
                            <td style="padding-top: {{ round($headerGapPt * 0.75, 1) }}pt; font-size: {{ $fs(8.25) }}; color: {{ $mutedColor }}; line-height: {{ $lh }};">{{ $basics['tagline'] }}</td>
                        </tr>
                    @endif
                </table>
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
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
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
                                'summaryLh' => $summaryLh,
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
                                'summaryLh' => $summaryLh,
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
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td style="font-family: {{ $hFont }}; font-size: {{ $fs(21.5) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.06;">{{ $basics['full_name'] ?: 'Votre Nom' }}</td>
                    </tr>
                    @if (filled($basics['headline'] ?? ''))
                        <tr>
                            <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-family: {{ $hFont }}; font-size: {{ $fs(8.8) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1.2pt; color: {{ $mutedColor }}; line-height: 1.28;">{{ $basics['headline'] }}</td>
                        </tr>
                    @endif
                    @if ($summarySection)
                        <tr>
                            <td style="padding-top: {{ $headerGapPt }}pt; font-size: {{ $fs(8.3) }}; color: {{ $textColor }}; line-height: {{ $summaryLh }};">{!! $schema->formatRichText($summarySection['content'] ?? '') !!}</td>
                        </tr>
                    @endif
                </table>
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
                        @php
                            $otSplitSocials = ($socialPlacement === 'sidebar' && count($socialContactItems) > 0);
                            $otCoreList = $otSplitSocials ? $coreContactItems : $contactItems;
                        @endphp
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            <tr><td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.3) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $primary }}; padding-bottom: 4.5pt; border-bottom: 0.75pt solid {{ $ruleColor }};">{{ $ui['contact'] }}</td></tr>
                            <tr><td style="padding-top: 8pt; font-size: 0; line-height: 0;"></td></tr>
                        </table>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            @foreach ($otCoreList as $ct)
                                <tr>
                                    @if ($showIcons)
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: 4.2pt;">
                                            <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $accent) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt="">
                                        </td>
                                    @endif
                                    <td valign="middle" style="font-size: {{ $fs(7.55) }}; color: {{ $mutedColor }}; padding-bottom: 4.2pt;">
                                        @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                        @if ($otSplitSocials)
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;"><tr><td style="padding-top: {{ round($sectionGap * 0.85, 1) }}pt; font-size: 0; line-height: 0;"></td></tr></table>
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr><td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.3) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $primary }}; padding-bottom: 4.5pt; border-bottom: 0.75pt solid {{ $ruleColor }};">{{ $ui['social_links'] }}</td></tr>
                                <tr><td style="padding-top: 8pt; font-size: 0; line-height: 0;"></td></tr>
                            </table>
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                @foreach ($socialContactItems as $si => $sct)
                                    <tr>
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: {{ $si === count($socialContactItems) - 1 ? '0' : '4.2pt' }};">
                                            <img src="{{ $pdfService->svgIconDataUri($sct['icon'], $accent) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt="">
                                        </td>
                                        <td valign="middle" style="font-size: {{ $fs(7.55) }}; color: {{ $textColor }}; padding-bottom: {{ $si === count($socialContactItems) - 1 ? '0' : '4.2pt' }};">
                                            <a href="{{ $sct['url'] }}">{{ $sct['label'] }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => false, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '15pt' }} {{ $marginMm }}mm {{ $bottomPt }}pt 18pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'useTimeline' => true, 'timelineVariant' => 'solid', 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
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
    @php
        $hContactList = $socialPlacement === 'icons-only' ? $coreContactItems : $contactItems;
    @endphp
    <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: 1.2pt solid {{ $primary }};">
        <tr>
            <td align="{{ $showPhoto ? 'left' : 'center' }}" valign="middle" style="padding-bottom: 11pt;">
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td align="{{ $showPhoto ? 'left' : 'center' }}" style="font-family: {{ $hFont }}; font-size: {{ $fs(20.5) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</td>
                    </tr>
                    @if (filled($basics['headline'] ?? ''))
                        <tr>
                            <td align="{{ $showPhoto ? 'left' : 'center' }}" style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-size: {{ $fs(9.5) }}; color: {{ $mutedColor }}; line-height: 1.28;">{{ $basics['headline'] }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td align="{{ $showPhoto ? 'left' : 'center' }}" style="padding-top: {{ $headerGapPt }}pt;">
                            <table align="{{ $showPhoto ? 'left' : 'center' }}" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    @foreach ($hContactList as $ci => $ct)
                                        @if ($ci > 0)
                                            <td valign="middle" style="font-size: {{ $fs(7.3) }}; color: #cbd5e1; padding: 0 7pt;">|</td>
                                        @endif
                                        @if ($showIcons)
                                            <td valign="middle" style="padding-right: 3pt;">
                                                <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $primary) }}" style="width: {{ round($iconSz - 0.5, 1) }}pt; height: {{ round($iconSz - 0.5, 1) }}pt; display: block;" alt="">
                                            </td>
                                        @endif
                                        <td valign="middle" style="font-size: {{ $fs(7.3) }}; color: {{ $mutedColor }}; white-space: nowrap;">
                                            @if ($ct['url'])<a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a>@else{{ $ct['label'] }}@endif
                                        </td>
                                    @endforeach
                                    @if ($socialPlacement === 'icons-only' && count($socialContactItems) > 0)
                                        @if (count($hContactList) > 0)
                                            <td valign="middle" style="font-size: {{ $fs(7.3) }}; color: #cbd5e1; padding: 0 7pt;">|</td>
                                        @endif
                                        @foreach ($socialContactItems as $si => $sct)
                                            <td valign="middle" style="{{ $si > 0 ? 'padding-left: 5pt;' : '' }}">
                                                <a href="{{ $sct['url'] }}"><img src="{{ $pdfService->svgIconDataUri($sct['icon'], $primary) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt=""></a>
                                            </td>
                                        @endforeach
                                    @endif
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
            @if ($showPhoto)
                <td width="76" align="right" valign="middle" style="padding-bottom: 11pt;">
                    <img src="{{ $photoPath }}" style="width: 20mm; height: 22mm; border: 0.75pt solid #cbd5e1;" alt="">
                </td>
            @endif
        </tr>
    </table>
    <table width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding-top: {{ round($sectionGap * 0.85, 1) }}pt; font-size: 0; line-height: 0;"></td></tr></table>

    @foreach ($singleColSections as $sIdx => $section)
        @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $sIdx === 0, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
    @endforeach

@elseif ($templateKey === 'executive')
    {{-- 4. EXECUTIVE DIRIGEANT --}}
    @php
        $execContactList = $socialPlacement === 'icons-only' ? $coreContactItems : $contactItems;
    @endphp
    <div style="background-color: {{ $accent }}; height: 4pt; font-size: 0; line-height: 0;"></div>
    <table width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td valign="middle" style="padding: {{ $marginTopMm }}mm {{ $showPhoto ? '12pt' : $marginMm.'mm' }} 10pt {{ $marginMm }}mm;">
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td style="font-family: {{ $hFont }}; font-size: {{ $fs(21.5) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.06;">{{ $basics['full_name'] ?: 'Votre Nom' }}</td>
                    </tr>
                    @if (filled($basics['headline'] ?? ''))
                        <tr>
                            <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-family: {{ $hFont }}; font-size: {{ $fs(10.0) }}; font-weight: bold; color: {{ $accent }}; line-height: 1.28;">{{ $basics['headline'] }}</td>
                        </tr>
                    @endif
                    @if (filled($basics['tagline'] ?? ''))
                        <tr>
                            <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-size: {{ $fs(8.1) }}; color: {{ $mutedColor }}; line-height: {{ $lh }};">{{ $basics['tagline'] }}</td>
                        </tr>
                    @endif
                </table>
            </td>
            @if ($showPhoto)
                <td width="95" align="right" valign="middle" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm 10pt 0;">
                    <img src="{{ $photoPath }}" style="width: 21mm; height: 23mm; border: 0.75pt solid #cbd5e1;" alt="">
                </td>
            @endif
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" style="border-top: 0.6pt solid {{ $ruleColor }}; border-bottom: 0.6pt solid {{ $ruleColor }}; background-color: #f8fafc;">
        <tr>
            <td style="padding: 7pt {{ $marginMm }}mm;">
                <table cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        @foreach ($execContactList as $ci => $ct)
                            @if ($ci > 0)
                                <td valign="middle" style="font-size: {{ $fs(7.1) }}; color: #cbd5e1; padding: 0 7pt;">|</td>
                            @endif
                            @if ($showIcons)
                                <td valign="middle" style="padding-right: 3pt;">
                                    <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $accent) }}" style="width: {{ round($iconSz - 0.3, 1) }}pt; height: {{ round($iconSz - 0.3, 1) }}pt; display: block;" alt="">
                                </td>
                            @endif
                            <td valign="middle" style="font-size: {{ $fs(7.1) }}; color: {{ $mutedColor }}; white-space: nowrap;">
                                @if ($ct['url'])<a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a>@else{{ $ct['label'] }}@endif
                            </td>
                        @endforeach
                        @if ($socialPlacement === 'icons-only' && count($socialContactItems) > 0)
                            @if (count($execContactList) > 0)
                                <td valign="middle" style="font-size: {{ $fs(7.1) }}; color: #cbd5e1; padding: 0 7pt;">|</td>
                            @endif
                            @foreach ($socialContactItems as $si => $sct)
                                <td valign="middle" style="{{ $si > 0 ? 'padding-left: 5pt;' : '' }}">
                                    <a href="{{ $sct['url'] }}"><img src="{{ $pdfService->svgIconDataUri($sct['icon'], $accent) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt=""></a>
                                </td>
                            @endforeach
                        @endif
                    </tr>
                </table>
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

    @foreach ($execPages as $epIdx => $epSections)
        @if ($epIdx > 0)
            <pagebreak />
        @endif
        <div style="padding: {{ $epIdx > 0 ? $topPt.'pt' : '14pt' }} {{ $marginMm }}mm {{ $marginBottomMm }}mm {{ $marginMm }}mm;">
            @foreach ($epSections as $sIdx => $section)
                @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $sIdx === 0, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
            @endforeach
        </div>
    @endforeach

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
                        @php
                            $mlSplitSocials = ($socialPlacement === 'sidebar' && count($socialContactItems) > 0);
                            $mlCoreList = $mlSplitSocials ? $coreContactItems : $contactItems;
                        @endphp
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            <tr><td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.2) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $sideTitleColor }}; padding-bottom: 4.5pt; border-bottom: 0.75pt solid {{ $sideRuleColor }};">{{ $ui['contact'] }}</td></tr>
                            <tr><td style="padding-top: 8pt; font-size: 0; line-height: 0;"></td></tr>
                        </table>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            @foreach ($mlCoreList as $ct)
                                <tr>
                                    @if ($showIcons)
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: 4.2pt;">
                                            <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $sideIconColor) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt="">
                                        </td>
                                    @endif
                                    <td valign="middle" style="font-size: {{ $fs(7.5) }}; color: {{ $sideContactColor }}; padding-bottom: 4.2pt;">
                                        @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                        @if ($mlSplitSocials)
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;"><tr><td style="padding-top: {{ round($sectionGap * 0.85, 1) }}pt; font-size: 0; line-height: 0;"></td></tr></table>
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr><td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.2) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $sideTitleColor }}; padding-bottom: 4.5pt; border-bottom: 0.75pt solid {{ $sideRuleColor }};">{{ $ui['social_links'] }}</td></tr>
                                <tr><td style="padding-top: 8pt; font-size: 0; line-height: 0;"></td></tr>
                            </table>
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                @foreach ($socialContactItems as $si => $sct)
                                    <tr>
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: {{ $si === count($socialContactItems) - 1 ? '0' : '4.2pt' }};">
                                            <img src="{{ $pdfService->svgIconDataUri($sct['icon'], $sideIconColor) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt="">
                                        </td>
                                        <td valign="middle" style="font-size: {{ $fs(7.5) }}; color: {{ $sideContactColor }}; padding-bottom: {{ $si === count($socialContactItems) - 1 ? '0' : '4.2pt' }};">
                                            <a href="{{ $sct['url'] }}">{{ $sct['label'] }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm {{ $marginBottomMm }}mm 18pt;">
                    @if ($pIdx === 0)
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; border-bottom: 1.5pt solid {{ $accent }};">
                            <tr>
                                <td style="font-family: {{ $hFont }}; font-size: {{ $fs(20) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</td>
                            </tr>
                            @if (filled($basics['headline'] ?? ''))
                                <tr>
                                    <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-family: {{ $hFont }}; font-size: {{ $fs(9.8) }}; font-weight: bold; color: {{ $accent }}; line-height: 1.28;">{{ $basics['headline'] }}</td>
                                </tr>
                            @endif
                            @if (filled($basics['tagline'] ?? ''))
                                <tr>
                                    <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-size: {{ $fs(8.0) }}; color: {{ $mutedColor }}; line-height: {{ $lh }};">{{ $basics['tagline'] }}</td>
                                </tr>
                            @endif
                            <tr><td style="padding-top: 10pt; font-size: 0; line-height: 0;"></td></tr>
                        </table>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;"><tr><td style="padding-top: {{ round($sectionGap * 0.85, 1) }}pt; font-size: 0; line-height: 0;"></td></tr></table>
                    @endif

                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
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
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; border-bottom: 1.5pt solid {{ $primary }};">
                            <tr>
                                <td style="font-family: {{ $hFont }}; font-size: {{ $fs(20) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</td>
                            </tr>
                            @if (filled($basics['headline'] ?? ''))
                                <tr>
                                    <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-family: {{ $hFont }}; font-size: {{ $fs(9.8) }}; font-weight: bold; color: {{ $accent }}; line-height: 1.28;">{{ $basics['headline'] }}</td>
                                </tr>
                            @endif
                            @if (filled($basics['tagline'] ?? ''))
                                <tr>
                                    <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-size: {{ $fs(8.0) }}; color: {{ $mutedColor }}; line-height: {{ $lh }};">{{ $basics['tagline'] }}</td>
                                </tr>
                            @endif
                            <tr><td style="padding-top: 10pt; font-size: 0; line-height: 0;"></td></tr>
                        </table>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;"><tr><td style="padding-top: {{ round($sectionGap * 0.85, 1) }}pt; font-size: 0; line-height: 0;"></td></tr></table>
                    @endif

                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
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
                        @php
                            $mrSplitSocials = ($socialPlacement === 'sidebar' && count($socialContactItems) > 0);
                            $mrCoreList = $mrSplitSocials ? $coreContactItems : $contactItems;
                        @endphp
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            <tr><td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.2) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $sideTitleColor }}; padding-bottom: 4.5pt; border-bottom: 0.75pt solid {{ $sideRuleColor }};">{{ $ui['contact'] }}</td></tr>
                            <tr><td style="padding-top: 8pt; font-size: 0; line-height: 0;"></td></tr>
                        </table>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            @foreach ($mrCoreList as $ct)
                                <tr>
                                    @if ($showIcons)
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: 4.2pt;">
                                            <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $sideIconColor) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt="">
                                        </td>
                                    @endif
                                    <td valign="middle" style="font-size: {{ $fs(7.5) }}; color: {{ $sideContactColor }}; padding-bottom: 4.2pt;">
                                        @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                        @if ($mrSplitSocials)
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;"><tr><td style="padding-top: {{ round($sectionGap * 0.85, 1) }}pt; font-size: 0; line-height: 0;"></td></tr></table>
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr><td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.2) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $sideTitleColor }}; padding-bottom: 4.5pt; border-bottom: 0.75pt solid {{ $sideRuleColor }};">{{ $ui['social_links'] }}</td></tr>
                                <tr><td style="padding-top: 8pt; font-size: 0; line-height: 0;"></td></tr>
                            </table>
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                @foreach ($socialContactItems as $si => $sct)
                                    <tr>
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: {{ $si === count($socialContactItems) - 1 ? '0' : '4.2pt' }};">
                                            <img src="{{ $pdfService->svgIconDataUri($sct['icon'], $sideIconColor) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt="">
                                        </td>
                                        <td valign="middle" style="font-size: {{ $fs(7.5) }}; color: {{ $sideContactColor }}; padding-bottom: {{ $si === count($socialContactItems) - 1 ? '0' : '4.2pt' }};">
                                            <a href="{{ $sct['url'] }}">{{ $sct['label'] }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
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
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td style="font-family: {{ $hFont }}; font-size: {{ $fs(22) }}; font-weight: bold; color: {{ $primary }}; line-height: 1.04;">{{ $basics['full_name'] ?: 'Votre Nom' }}</td>
                    </tr>
                    @if (filled($basics['headline'] ?? ''))
                        <tr>
                            <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-family: {{ $hFont }}; font-size: {{ $fs(9.8) }}; font-weight: bold; color: {{ $accent }}; line-height: 1.28;">{{ $basics['headline'] }}</td>
                        </tr>
                    @endif
                    @if (filled($basics['tagline'] ?? ''))
                        <tr>
                            <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-size: {{ $fs(8.0) }}; color: {{ $mutedColor }}; line-height: {{ $lh }};">{{ $basics['tagline'] }}</td>
                        </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    @foreach ($singleColSections as $sIdx => $section)
        @php
            $sItems = array_values(array_filter($section['items'] ?? [], fn ($it) => (bool) ($it['enabled'] ?? true)));
            $hasContent = $section['type'] === 'summary' ? filled($section['content'] ?? '') : (filled($section['content'] ?? '') || count($sItems) > 0);
            $pageBreak = (bool) ($section['page_break_before'] ?? false);
        @endphp
        @if ($hasContent)
            @if ($pageBreak)
                <pagebreak />
            @endif
            <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: {{ $sIdx === count($singleColSections) - 1 ? 'none' : '0.7pt solid #d4d4d8' }};">
                <tr>
                    <td width="28%" valign="top" style="font-family: {{ $hFont }}; padding: {{ round($sectionGap * 0.72) }}pt 12pt {{ round($sectionGap * 0.68) }}pt 0; font-size: {{ $fs(7.4) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $primary }};">
                        {{ $section['title'] }}
                    </td>
                    <td width="72%" valign="top" style="padding: {{ round($sectionGap * 0.72) }}pt 0 {{ round($sectionGap * 0.68) }}pt 0;">
                        @include('cv.mpdf.section', ['section' => array_merge($section, ['page_break_before' => false]), 'isFirst' => true, 'hideHeading' => true, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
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
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td style="font-size: {{ $fs(6.8) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 1.2pt; color: #93c5fd;">{{ $ui['profile'] }}</td>
                    </tr>
                    <tr>
                        <td style="padding-top: 5pt; font-family: {{ $hFont }}; font-size: {{ $fs(19.5) }}; font-weight: bold; color: #ffffff; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</td>
                    </tr>
                    @if (filled($basics['headline'] ?? ''))
                        <tr>
                            <td style="padding-top: {{ round($headerGapPt * 0.65, 1) }}pt; font-family: {{ $hFont }}; font-size: {{ $fs(9.5) }}; font-weight: bold; color: #60a5fa; line-height: 1.28;">{{ $basics['headline'] }}</td>
                        </tr>
                    @endif
                    @if (filled($basics['tagline'] ?? ''))
                        <tr>
                            <td style="padding-top: {{ round($headerGapPt * 0.6, 1) }}pt; font-size: {{ $fs(7.8) }}; color: #cbd5e1; line-height: {{ $lh }};">{{ $basics['tagline'] }}</td>
                        </tr>
                    @endif
                </table>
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
                        @php
                            $koraSplitSocials = ($socialPlacement === 'sidebar' && count($socialContactItems) > 0);
                            $koraCoreList = $koraSplitSocials ? $coreContactItems : $contactItems;
                        @endphp
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            <tr>
                                <td width="3" style="width: 3pt; background-color: {{ $accent }}; font-size: 0; line-height: 0;"></td>
                                <td width="7" style="width: 7pt; font-size: 0; line-height: 0;"></td>
                                <td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.2) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9pt; color: {{ $sideTitleColor }};">{{ $ui['contact'] }}</td>
                            </tr>
                            <tr><td colspan="3" style="padding-top: 7pt; font-size: 0; line-height: 0;"></td></tr>
                        </table>
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                            @foreach ($koraCoreList as $ct)
                                <tr>
                                    @if ($showIcons)
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: 3.8pt;">
                                            <img src="{{ $pdfService->svgIconDataUri($ct['icon'], $sideIconColor) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt="">
                                        </td>
                                    @endif
                                    <td valign="middle" style="font-size: {{ $fs(7.4) }}; color: {{ $sideContactColor }}; padding-bottom: 3.8pt;">
                                        @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                        @if ($koraSplitSocials)
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;"><tr><td style="padding-top: {{ round($sectionGap * 0.8, 1) }}pt; font-size: 0; line-height: 0;"></td></tr></table>
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td width="3" style="width: 3pt; background-color: {{ $accent }}; font-size: 0; line-height: 0;"></td>
                                    <td width="7" style="width: 7pt; font-size: 0; line-height: 0;"></td>
                                    <td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.2) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9pt; color: {{ $sideTitleColor }};">{{ $ui['social_links'] }}</td>
                                </tr>
                                <tr><td colspan="3" style="padding-top: 7pt; font-size: 0; line-height: 0;"></td></tr>
                            </table>
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                @foreach ($socialContactItems as $si => $sct)
                                    <tr>
                                        <td width="13" valign="middle" style="width: 13pt; padding-bottom: {{ $si === count($socialContactItems) - 1 ? '0' : '3.8pt' }};">
                                            <img src="{{ $pdfService->svgIconDataUri($sct['icon'], $sideIconColor) }}" style="width: {{ $iconSz }}pt; height: {{ $iconSz }}pt; display: block;" alt="">
                                        </td>
                                        <td valign="middle" style="font-size: {{ $fs(7.4) }}; color: {{ $sideContactColor }}; padding-bottom: {{ $si === count($socialContactItems) - 1 ? '0' : '3.8pt' }};">
                                            <a href="{{ $sct['url'] }}">{{ $sct['label'] }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="3%" style="font-size: 0; line-height: 0;"></td>
                <td width="{{ $mainW - 3 }}%" valign="top" style="background-color: #ffffff; border: 0.6pt solid #e5e7eb; padding: 13pt 15pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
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
            <td valign="middle" style="padding: {{ $marginTopMm }}mm 12pt 12pt {{ $marginMm }}mm;">
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td style="font-family: {{ $hFont }}; font-size: {{ $fs(17.5) }}; font-weight: bold; color: #ffffff; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</td>
                    </tr>
                    @if (filled($basics['headline'] ?? ''))
                        <tr>
                            <td style="padding-top: {{ round($headerGapPt * 0.55, 1) }}pt; font-size: {{ $fs(9) }}; color: #a5b4fc; line-height: 1.28;">{{ $basics['headline'] }}</td>
                        </tr>
                    @endif
                </table>
            </td>
            <td align="right" valign="middle" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm 12pt 8pt;">
                <table align="right" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    @foreach ([
                        ['val' => $basics['email'] ?? '', 'icon' => 'mail'],
                        ['val' => $basics['phone'] ?? '', 'icon' => 'phone'],
                        ['val' => $basics['location'] ?? '', 'icon' => 'location'],
                    ] as $tcIdx => $tc)
                        @if (filled($tc['val']))
                            <tr>
                                <td align="right" valign="middle" style="font-size: {{ $fs(7.4) }}; color: #e2e8f0; padding-bottom: {{ $tcIdx === 2 ? '0' : '2.8pt' }};">{{ $tc['val'] }}</td>
                                @if ($showIcons)
                                    <td width="12" valign="middle" style="width: 12pt; padding-left: 4pt; padding-bottom: {{ $tcIdx === 2 ? '0' : '2.8pt' }};">
                                        <img src="{{ $pdfService->svgIconDataUri($tc['icon'], '#a5b4fc') }}" style="width: {{ round($iconSz - 0.6, 1) }}pt; height: {{ round($iconSz - 0.6, 1) }}pt; display: block;" alt="">
                                    </td>
                                @endif
                            </tr>
                        @endif
                    @endforeach
                </table>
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
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr><td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.0) }}; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9pt; color: {{ $sideTitleColor }}; padding-bottom: 4pt; border-bottom: 0.7pt solid {{ $sideRuleColor }};">{{ $ui['social_links'] }}</td></tr>
                                <tr><td style="padding-top: 7pt; font-size: 0; line-height: 0;"></td></tr>
                            </table>
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                @if (filled($basics['mobility'] ?? ''))
                                    <tr>
                                        @if ($showIcons)<td width="12" valign="middle" style="width: 12pt; padding-bottom: 3.5pt;"><img src="{{ $pdfService->svgIconDataUri('mobility', $sideIconColor) }}" style="width: {{ round($iconSz - 0.5, 1) }}pt; height: {{ round($iconSz - 0.5, 1) }}pt; display: block;" alt=""></td>@endif
                                        <td valign="middle" style="font-size: {{ $fs(7.3) }}; color: {{ $sideContactColor }}; padding-bottom: 3.5pt;">{{ $basics['mobility'] }}</td>
                                    </tr>
                                @endif
                                @foreach ($socialContactItems as $sct)
                                    <tr>
                                        @if ($showIcons)<td width="12" valign="middle" style="width: 12pt; padding-bottom: 3.5pt;"><img src="{{ $pdfService->svgIconDataUri($sct['icon'], $sideIconColor) }}" style="width: {{ round($iconSz - 0.5, 1) }}pt; height: {{ round($iconSz - 0.5, 1) }}pt; display: block;" alt=""></td>@endif
                                        <td valign="middle" style="font-size: {{ $fs(7.3) }}; color: {{ $sideContactColor }}; padding-bottom: 3.5pt;"><a href="{{ $sct['url'] }}">{{ $sct['label'] }}</a></td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '13pt' }} {{ $marginMm }}mm {{ $bottomPt }}pt 16pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false, 'headingFont' => $hFont, 'fs' => $fs, 'summaryLh' => $summaryLh])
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
