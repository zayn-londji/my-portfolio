@php
    $schema = $schema ?? app(\App\Services\Cv\CvSchemaService::class);
    $pdfService = $pdfService ?? app(\App\Services\Cv\CvPdfExportService::class);
    $templateKey = $schema->templateExists($template ?? 'timeline-ribbon') ? $template : 'timeline-ribbon';
    $templateMeta = $schema->templateMeta($templateKey);
    $ui = $schema->uiStrings($locale ?? 'fr');

    $primary = $design['primary_color'] ?? '#0d1118';
    $accent = $design['accent_color'] ?? '#2563eb';
    $textColor = $design['text_color'] ?? '#1f2937';
    $mutedColor = $design['muted_color'] ?? '#5b6472';
    $sidebarBg = $design['sidebar_bg'] ?? '#f5f5e9';
    $sidebarW = max(24, min(40, (int) ($design['sidebar_width'] ?? 32)));
    $mainW = 100 - $sidebarW;
    $marginMm = max(6, min(24, (int) ($design['margin_mm'] ?? 13)));
    $marginTopMm = max(8, min(28, (int) ($design['margin_top_mm'] ?? 16)));
    $marginBottomMm = max(8, min(28, (int) ($design['margin_bottom_mm'] ?? 14)));
    $sectionGap = (int) ($design['section_gap'] ?? 20);
    $isDarkSidebar = $schema->isDarkColor($sidebarBg);
    $ruleColor = $pdfService->mixHex($primary, '#ffffff', 0.84);
    $showPhoto = (bool) ($design['show_photo'] ?? true) && filled($photoPath ?? null);
    $photoShape = $design['photo_shape'] ?? 'rounded';
    $photoRadius = $photoShape === 'circle' ? '999px' : ($photoShape === 'rounded' ? '6px' : '0px');

    $fontMap = [
        'merriweather-inter' => 'dejavuserif',
        'jakarta-jakarta' => 'dejavusans',
        'syne-jakarta' => 'dejavusans',
        'inter-inter' => 'dejavusans',
        'dmsans-inter' => 'dejavusans',
        'jetbrains-inter' => 'dejavusans',
    ];
    $bodyFont = $fontMap[$design['font_pairing'] ?? 'jakarta-jakarta'] ?? 'dejavusans';
    $scale = ((int) ($design['font_size_scale'] ?? 100)) / 100;
    $basePt = round(8.6 * $scale, 2);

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

    // Contact lines helper array
    $contactItems = [];
    if (filled($basics['email'] ?? '')) {
        $contactItems[] = ['label' => $basics['email'], 'url' => 'mailto:'.$basics['email']];
    }
    if (filled($basics['phone'] ?? '')) {
        $contactItems[] = ['label' => $basics['phone'], 'url' => 'tel:'.preg_replace('/\s+/', '', $basics['phone'])];
    }
    if (filled($basics['location'] ?? '')) {
        $contactItems[] = ['label' => $basics['location'], 'url' => null];
    }
    if (filled($basics['mobility'] ?? '')) {
        $contactItems[] = ['label' => $basics['mobility'], 'url' => null];
    }
    if ($wUrl = $schema->safeUrl($basics['website'] ?? '')) {
        $contactItems[] = ['label' => $schema->shortDisplayUrl($basics['website']), 'url' => $wUrl];
    }
    foreach ($basics['links'] ?? [] as $lnk) {
        if ($lUrl = $schema->safeUrl($lnk['url'] ?? '')) {
            $contactItems[] = ['label' => $lnk['label'] ?: $schema->shortDisplayUrl($lnk['url']), 'url' => $lUrl];
        }
    }

    $sideContactColor = $isDarkSidebar ? '#e2e8f0' : $mutedColor;
    $sideTitleColor = $isDarkSidebar ? '#ffffff' : $primary;
    $sideRuleColor = $isDarkSidebar ? 'rgba(255,255,255,0.22)' : $ruleColor;

    // Split 2-column main sections into page chunks on explicit page_break_before
    // (mPDF moves an entire <table> to page 2 if <pagebreak /> is placed inside a <td>)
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

    $pageFormat = ($design['page_format'] ?? 'A4') === 'letter' ? 'Letter' : 'A4';
    $pMm = $marginMm * 2.83465;
    $topPad = in_array($templateKey, ['timeline-ribbon', 'modern-left', 'modern-right', 'executive', 'tech-compact', 'organic-timeline'], true) ? 0 : $marginTopMm;
    $sidePad = in_array($templateKey, ['timeline-ribbon', 'modern-left', 'modern-right', 'executive', 'tech-compact', 'organic-timeline'], true) ? 0 : $marginMm;
    $mPt = round($marginMm * 2.83465, 1);
    $topPt = round($marginTopMm * 2.83465, 1);
    $bottomPt = round($marginBottomMm * 2.83465, 1);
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
            font-family: {{ $bodyFont }};
            font-size: {{ $basePt }}pt;
            color: {{ $textColor }};
            line-height: 1.42;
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
    {{-- 1. TIMELINE & BANDEAU (Header + Full-width contact ribbon + Continuous 2-col body) --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #ffffff;">
        <tr>
            @if ($showPhoto)
                <td style="width: {{ $sidebarW }}%; background-color: {{ $sidebarBg }}; padding: 0; vertical-align: top;">
                    <img src="{{ $photoPath }}" style="width: 100%; display: block;" alt="">
                </td>
            @endif
            <td style="width: {{ $showPhoto ? $mainW : 100 }}%; padding: {{ $topPt }}pt {{ $mPt }}pt 18pt {{ $showPhoto ? '14pt' : $mPt.'pt' }}; vertical-align: middle;">
                <div style="font-size: 20pt; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-size: 10.5pt; font-weight: bold; color: {{ $accent }}; margin-top: 3pt;">{{ $basics['headline'] }}</div>
                @endif
                @if ($summarySection)
                    <div style="font-size: 8.3pt; color: {{ $textColor }}; margin-top: 6pt; line-height: 1.44;">{!! $schema->formatRichText($summarySection['content'] ?? '') !!}</div>
                @elseif (filled($basics['tagline'] ?? ''))
                    <div style="font-size: 8.4pt; color: {{ $mutedColor }}; margin-top: 5pt;">{{ $basics['tagline'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-top: 1.2pt solid {{ $accent }}; border-bottom: 1.2pt solid {{ $accent }};">
        <tr>
            <td align="center" style="padding: 5.5pt {{ $marginMm }}mm; font-size: 6.9pt; color: {{ $primary }};">
                @foreach ($contactItems as $ci => $ct)
                    @if ($ci > 0) <span style="color: {{ $accent }};">&nbsp;&middot;&nbsp;</span> @endif
                    <span style="white-space: nowrap;">@if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif</span>
                @endforeach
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
                <td width="{{ $sidebarW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '13pt' }} 12pt {{ $bottomPt }}pt {{ $marginMm }}mm;">
                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $sIdx === 0, 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false])
                        @endforeach
                    @else
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '13pt' }} {{ $marginMm }}mm {{ $bottomPt }}pt 16pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'useTimeline' => true, 'timelineVariant' => 'hollow', 'allowInlinePageBreak' => false])
                        @endforeach
                    @else
                        &nbsp;
                    @endif
                </td>
            </tr>
        </table>
    @endfor

@elseif ($templateKey === 'organic-timeline')
    {{-- 2. ÉDITORIAL TIMELINE (Soft light header + clean 2 columns + solid timeline) --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: 0.75pt solid {{ $ruleColor }}; background-color: #fbfcfd;">
        <tr>
            @if ($showPhoto)
                <td width="110" valign="middle" style="padding: {{ $marginTopMm }}mm 0 10mm {{ $marginMm }}mm;">
                    <img src="{{ $photoPath }}" style="width: 28mm; height: 32mm; border-radius: {{ $photoRadius }}; border: 1pt solid #cbd5e1;" alt="">
                </td>
            @endif
            <td valign="middle" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm 10mm {{ $showPhoto ? '14pt' : $marginMm.'mm' }};">
                <div style="font-size: 21pt; font-weight: bold; color: {{ $primary }}; line-height: 1.06;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-size: 8.8pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1.3pt; color: {{ $mutedColor }}; margin-top: 4pt;">{{ $basics['headline'] }}</div>
                @endif
                @if ($summarySection)
                    <div style="font-size: 8.3pt; color: {{ $textColor }}; margin-top: 7pt; line-height: 1.46;">{!! $schema->formatRichText($summarySection['content'] ?? '') !!}</div>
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
                <td width="{{ $sidebarW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '14pt' }} 13pt {{ $bottomPt }}pt {{ $marginMm }}mm; border-right: 0.75pt solid {{ $ruleColor }};">
                    @if ($pIdx === 0)
                        <div style="font-size: 9.5pt; font-weight: bold; color: {{ $primary }}; margin-bottom: 6pt;">{{ $ui['contact'] }}</div>
                        @foreach ($contactItems as $ct)
                            <div style="font-size: 7.7pt; color: {{ $mutedColor }}; margin-bottom: 4pt;">
                                @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                            </div>
                        @endforeach
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => false, 'allowInlinePageBreak' => false])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '14pt' }} {{ $marginMm }}mm {{ $bottomPt }}pt 16pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'useTimeline' => true, 'timelineVariant' => 'solid', 'allowInlinePageBreak' => false])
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
    <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: 1.2pt solid {{ $primary }}; padding-bottom: 9pt; margin-bottom: {{ round($sectionGap * 0.72) }}pt;">
        <tr>
            <td align="{{ $showPhoto ? 'left' : 'center' }}" valign="middle" style="padding-bottom: 8pt;">
                <div style="font-size: 20pt; font-weight: bold; color: {{ $primary }};">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-size: 9.5pt; color: {{ $mutedColor }}; margin-top: 2pt;">{{ $basics['headline'] }}</div>
                @endif
                <div style="font-size: 7.7pt; color: {{ $mutedColor }}; margin-top: 5pt;">
                    @foreach ($contactItems as $ci => $ct)
                        @if ($ci > 0) &nbsp;&middot;&nbsp; @endif
                        @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                    @endforeach
                </div>
            </td>
            @if ($showPhoto)
                <td width="76" align="right" valign="middle" style="padding-bottom: 8pt;">
                    <img src="{{ $photoPath }}" style="width: 20mm; height: 22mm; border: 0.75pt solid #cbd5e1;" alt="">
                </td>
            @endif
        </tr>
    </table>

    @foreach ($enabledSections as $sIdx => $section)
        @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $sIdx === 0])
    @endforeach

@elseif ($templateKey === 'executive')
    {{-- 4. EXECUTIVE DIRIGEANT (Accent top bar + crisp header + KPI strip + generous top-rules) --}}
    <div style="background-color: {{ $accent }}; height: 4pt; font-size: 1pt;">&nbsp;</div>
    <table width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td valign="middle" style="padding: {{ $marginTopMm }}mm {{ $showPhoto ? '12pt' : $marginMm.'mm' }} 8pt {{ $marginMm }}mm;">
                <div style="font-size: 21pt; font-weight: bold; color: {{ $primary }}; line-height: 1.06;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-size: 10.2pt; font-weight: bold; color: {{ $accent }}; margin-top: 3pt;">{{ $basics['headline'] }}</div>
                @endif
                @if (filled($basics['tagline'] ?? ''))
                    <div style="font-size: 8.2pt; color: {{ $mutedColor }}; margin-top: 3pt;">{{ $basics['tagline'] }}</div>
                @endif
            </td>
            @if ($showPhoto)
                <td width="95" align="right" valign="middle" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm 8pt 0;">
                    <img src="{{ $photoPath }}" style="width: 21mm; height: 23mm; border: 0.75pt solid #cbd5e1;" alt="">
                </td>
            @endif
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" style="border-top: 0.75pt solid {{ $ruleColor }}; border-bottom: 0.75pt solid {{ $ruleColor }}; background-color: #f8fafc;">
        <tr>
            <td style="padding: 5.5pt {{ $marginMm }}mm; font-size: 7pt; color: {{ $mutedColor }};">
                @foreach ($contactItems as $ci => $ct)
                    @if ($ci > 0) &nbsp;&middot;&nbsp; @endif
                    @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                @endforeach
            </td>
        </tr>
    </table>

    @php
        $kpis = array_values(array_filter($basics['kpis'] ?? [], fn ($k) => filled($k['value'] ?? '') || filled($k['label'] ?? '')));
    @endphp
    @if (count($kpis) > 0)
        <div style="padding: 10pt {{ $marginMm }}mm 0 {{ $marginMm }}mm;">
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: separate; border-spacing: 6pt 0;">
                <tr>
                    @foreach (array_slice($kpis, 0, 4) as $kpi)
                        <td style="background-color: #f8fafc; border: 0.6pt solid #e2e8f0; border-left: 2.5pt solid {{ $accent }}; padding: 5pt 8pt;">
                            <div style="font-size: 11pt; font-weight: bold; color: {{ $primary }};">{{ $kpi['value'] }}</div>
                            <div style="font-size: 6.9pt; color: {{ $mutedColor }}; margin-top: 1pt;">{{ $kpi['label'] }}</div>
                        </td>
                    @endforeach
                </tr>
            </table>
        </div>
    @endif

    <div style="padding: 12pt {{ $marginMm }}mm {{ $marginBottomMm }}mm {{ $marginMm }}mm;">
        @foreach ($enabledSections as $sIdx => $section)
            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $sIdx === 0])
        @endforeach
    </div>

@elseif ($templateKey === 'modern-left')
    {{-- 5. MODERN SPLIT LEFT (Continuous full-page sidebar) --}}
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
                <td width="{{ $sidebarW }}%" valign="top" style="padding: {{ $marginTopMm }}mm 12pt {{ $marginBottomMm }}mm {{ $marginMm }}mm;">
                    @if ($pIdx === 0)
                        @if ($showPhoto)
                            <div style="text-align: center; margin-bottom: 12pt;">
                                <img src="{{ $photoPath }}" style="width: 26mm; height: 26mm; border-radius: {{ $photoRadius }}; border: 2pt solid {{ $isDarkSidebar ? '#334155' : '#cbd5e1' }};" alt="">
                            </div>
                        @endif
                        <div style="font-size: 8.2pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $sideTitleColor }}; border-bottom: 0.75pt solid {{ $sideRuleColor }}; padding-bottom: 3.5pt; margin-bottom: 7pt;">{{ $ui['contact'] }}</div>
                        @foreach ($contactItems as $ct)
                            <div style="font-size: 7.5pt; color: {{ $sideContactColor }}; margin-bottom: 4pt;">
                                @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                            </div>
                        @endforeach
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm {{ $marginBottomMm }}mm 16pt;">
                    @if ($pIdx === 0)
                        <div style="border-bottom: 2pt solid {{ $accent }}; padding-bottom: 9pt; margin-bottom: {{ round($sectionGap * 0.72) }}pt;">
                            <div style="font-size: 19.5pt; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                            @if (filled($basics['headline'] ?? ''))
                                <div style="font-size: 9.8pt; font-weight: bold; color: {{ $accent }}; margin-top: 3pt;">{{ $basics['headline'] }}</div>
                            @endif
                            @if (filled($basics['tagline'] ?? ''))
                                <div style="font-size: 8pt; color: {{ $mutedColor }}; margin-top: 3pt;">{{ $basics['tagline'] }}</div>
                            @endif
                        </div>
                    @endif

                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
            </tr>
        </table>
    @endfor

@elseif ($templateKey === 'modern-right')
    {{-- 6. MODERN SPLIT RIGHT (Continuous full-page right sidebar) --}}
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
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $marginTopMm }}mm 16pt {{ $marginBottomMm }}mm {{ $marginMm }}mm;">
                    @if ($pIdx === 0)
                        <div style="border-bottom: 2pt solid {{ $primary }}; padding-bottom: 9pt; margin-bottom: {{ round($sectionGap * 0.72) }}pt;">
                            <div style="font-size: 19.5pt; font-weight: bold; color: {{ $primary }}; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                            @if (filled($basics['headline'] ?? ''))
                                <div style="font-size: 9.8pt; font-weight: bold; color: {{ $accent }}; margin-top: 3pt;">{{ $basics['headline'] }}</div>
                            @endif
                            @if (filled($basics['tagline'] ?? ''))
                                <div style="font-size: 8pt; color: {{ $mutedColor }}; margin-top: 3pt;">{{ $basics['tagline'] }}</div>
                            @endif
                        </div>
                    @endif

                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $sidebarW }}%" valign="top" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm {{ $marginBottomMm }}mm 12pt; border-left: 0.75pt solid {{ $ruleColor }};">
                    @if ($pIdx === 0)
                        @if ($showPhoto)
                            <div style="text-align: center; margin-bottom: 12pt;">
                                <img src="{{ $photoPath }}" style="width: 26mm; height: 26mm; border-radius: {{ $photoRadius }}; border: 2pt solid #cbd5e1;" alt="">
                            </div>
                        @endif
                        <div style="font-size: 8.2pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $sideTitleColor }}; border-bottom: 0.75pt solid {{ $sideRuleColor }}; padding-bottom: 3.5pt; margin-bottom: 7pt;">{{ $ui['contact'] }}</div>
                        @foreach ($contactItems as $ct)
                            <div style="font-size: 7.5pt; color: {{ $sideContactColor }}; margin-bottom: 4pt;">
                                @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                            </div>
                        @endforeach
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false])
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
            <td width="27%" valign="bottom" style="padding-bottom: 11pt; padding-right: 12pt;">
                @if ($showPhoto)
                    <img src="{{ $photoPath }}" style="width: 19mm; height: 21mm; margin-bottom: 6pt; border: 0.6pt solid #d4d4d8;" alt="">
                @endif
                @foreach ($contactItems as $ct)
                    <div style="font-size: 7.3pt; color: {{ $mutedColor }}; margin-bottom: 2.5pt;">
                        @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                    </div>
                @endforeach
            </td>
            <td width="73%" valign="bottom" style="padding-bottom: 11pt;">
                <div style="font-size: 22pt; font-weight: bold; color: {{ $primary }}; line-height: 1.02;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-size: 9.8pt; font-weight: bold; color: {{ $accent }}; margin-top: 4pt;">{{ $basics['headline'] }}</div>
                @endif
                @if (filled($basics['tagline'] ?? ''))
                    <div style="font-size: 8pt; color: {{ $mutedColor }}; margin-top: 3pt;">{{ $basics['tagline'] }}</div>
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
            <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: {{ $sIdx === count($enabledSections) - 1 ? 'none' : '0.75pt solid #d4d4d8' }};">
                <tr>
                    <td width="27%" valign="top" style="padding: {{ round($sectionGap * 0.65) }}pt 12pt {{ round($sectionGap * 0.62) }}pt 0; font-size: 7.4pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {{ $primary }};">
                        {{ $section['title'] }}
                    </td>
                    <td width="73%" valign="top" style="padding: {{ round($sectionGap * 0.65) }}pt 0 {{ round($sectionGap * 0.62) }}pt 0;">
                        @include('cv.mpdf.section', ['section' => array_merge($section, ['page_break_before' => false]), 'isFirst' => true, 'hideHeading' => true])
                    </td>
                </tr>
            </table>
        @endif
    @endforeach

@elseif ($templateKey === 'kora-editorial')
    {{-- 8. KORA EDITORIAL --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: {{ $primary }}; margin-bottom: 10pt;">
        <tr>
            <td valign="middle" style="padding: 13pt 16pt;">
                <div style="font-size: 6.8pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1.2pt; color: #93c5fd; margin-bottom: 4pt;">{{ $ui['profile'] }}</div>
                <div style="font-size: 19pt; font-weight: bold; color: #ffffff; line-height: 1.08;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-size: 9.5pt; font-weight: bold; color: #60a5fa; margin-top: 3pt;">{{ $basics['headline'] }}</div>
                @endif
                @if (filled($basics['tagline'] ?? ''))
                    <div style="font-size: 7.8pt; color: #cbd5e1; margin-top: 3pt;">{{ $basics['tagline'] }}</div>
                @endif
            </td>
            @if ($showPhoto)
                <td width="82" align="right" valign="middle" style="padding: 11pt 14pt 11pt 0;">
                    <img src="{{ $photoPath }}" style="width: 21mm; height: 22mm; border-radius: 6px; border: 1.5pt solid #334155;" alt="">
                </td>
            @endif
        </tr>
    </table>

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
                <td width="{{ $sidebarW }}%" valign="top" style="background-color: {{ $hasSideCard ? $sidebarBg : 'transparent' }}; border: {{ $hasSideCard ? '0.6pt solid #e5e5da' : 'none' }}; padding: 12pt 11pt;">
                    @if ($pIdx === 0)
                        <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 7pt;">
                            <tr>
                                <td width="3" style="width: 3pt; background-color: {{ $accent }}; font-size: 1pt;">&nbsp;</td>
                                <td width="7" style="width: 7pt; font-size: 1pt;">&nbsp;</td>
                                <td style="font-size: 8.2pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9pt; color: {{ $sideTitleColor }};">{{ $ui['contact'] }}</td>
                            </tr>
                        </table>
                        @foreach ($contactItems as $ct)
                            <div style="font-size: 7.4pt; color: {{ $sideContactColor }}; margin-bottom: 3.5pt;">
                                @if ($ct['url']) <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a> @else {{ $ct['label'] }} @endif
                            </div>
                        @endforeach
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="3%" style="font-size: 1pt;">&nbsp;</td>
                <td width="{{ $mainW - 3 }}%" valign="top" style="background-color: #ffffff; border: 0.6pt solid #e5e7eb; padding: 12pt 14pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false])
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
                <div style="font-size: 17.5pt; font-weight: bold; color: #ffffff;">{{ $basics['full_name'] ?: 'Votre Nom' }}</div>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-size: 9pt; color: #a5b4fc; margin-top: 2pt;">{{ $basics['headline'] }}</div>
                @endif
            </td>
            <td align="right" valign="middle" style="padding: {{ $marginTopMm }}mm {{ $marginMm }}mm 11pt 8pt; font-size: 7.4pt; color: #e2e8f0; line-height: 1.45;">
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
                <td width="{{ $sidebarW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '12pt' }} 11pt {{ $bottomPt }}pt {{ $marginMm }}mm; border-right: 0.6pt solid {{ $ruleColor }};">
                    @if ($pIdx === 0)
                        @if ($showPhoto)
                            <div style="margin-bottom: 10pt;">
                                <img src="{{ $photoPath }}" style="width: 20mm; height: 22mm;" alt="">
                            </div>
                        @endif
                        @if (filled($basics['website'] ?? '') || count($basics['links'] ?? []) > 0 || filled($basics['mobility'] ?? ''))
                            <div style="font-size: 8pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9pt; color: {{ $sideTitleColor }}; border-bottom: 0.7pt solid {{ $sideRuleColor }}; padding-bottom: 3pt; margin-bottom: 6pt;">{{ $ui['links'] }}</div>
                            @if (filled($basics['mobility'] ?? '')) <div style="font-size: 7.3pt; color: {{ $sideContactColor }}; margin-bottom: 3pt;">{{ $basics['mobility'] }}</div> @endif
                            @if (filled($basics['website'] ?? '')) <div style="font-size: 7.3pt; color: {{ $sideContactColor }}; margin-bottom: 3pt;">{{ $schema->shortDisplayUrl($basics['website']) }}</div> @endif
                            @foreach ($basics['links'] ?? [] as $lnk)
                                @if (filled($lnk['url'] ?? '')) <div style="font-size: 7.3pt; color: {{ $sideContactColor }}; margin-bottom: 3pt;">{{ $lnk['label'] ?: $schema->shortDisplayUrl($lnk['url']) }}</div> @endif
                            @endforeach
                        @endif
                    @endif

                    @if (count($sidePageSections) > 0)
                        @foreach ($sidePageSections as $sIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => ($pIdx > 0 && $sIdx === 0), 'inSidebar' => true, 'isDark' => $isDarkSidebar, 'allowInlinePageBreak' => false])
                        @endforeach
                    @elseif ($pIdx > 0)
                        &nbsp;
                    @endif
                </td>
                <td width="{{ $mainW }}%" valign="top" style="padding: {{ $pIdx > 0 ? $topPt.'pt' : '12pt' }} {{ $marginMm }}mm {{ $bottomPt }}pt 14pt;">
                    @if (count($pageSections) > 0)
                        @foreach ($pageSections as $mIdx => $section)
                            @include('cv.mpdf.section', ['section' => $section, 'isFirst' => $mIdx === 0, 'allowInlinePageBreak' => false])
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
