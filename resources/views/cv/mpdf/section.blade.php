@php
    $type = $section['type'] ?? 'custom';
    $items = array_values(array_filter($section['items'] ?? [], fn ($it) => (bool) ($it['enabled'] ?? true)));
    $dateFormat = $design['date_format'] ?? 'month_year';
    $skillsStyle = $design['skills_style'] ?? 'pills';
    $tagsStyle = $design['tags_style'] ?? 'subtle';
    $hideHeading = $hideHeading ?? false;
    $useTimeline = ($useTimeline ?? false) && in_array($type, ['experience', 'education', 'volunteering'], true);
    $timelineVariant = $timelineVariant ?? 'hollow';
    $inSidebar = $inSidebar ?? false;
    $isDark = $isDark ?? false;
    $sectionGap = (int) ($design['section_gap'] ?? 20);
    $itemGap = (int) ($design['item_gap'] ?? 12);
    $bulletGap = max(1, min(10, (int) ($design['bullet_gap'] ?? 4)));
    $scale = max(0.84, min(1.18, ((int) ($design['font_size_scale'] ?? 100)) / 100));
    $lh = max(1.20, min(1.85, (float) ($design['line_height'] ?? 1.48)));
    $fs = $fs ?? static fn (float $pt): string => round($pt * $scale, 2).'pt';
    $hFont = $headingFont ?? 'dejavusans';
    $dividerStyle = $design['divider_style'] ?? 'underline-thin';
    $isFirst = $isFirst ?? false;
    $pageBreak = (bool) ($section['page_break_before'] ?? false);

    $primaryHex = $design['primary_color'] ?? '#0f172a';
    $accentHex = $design['accent_color'] ?? '#2563eb';
    $pColor = $isDark ? '#ffffff' : $primaryHex;
    $aColor = $isDark ? '#93c5fd' : $accentHex;
    $tColor = $isDark ? '#e2e8f0' : ($design['text_color'] ?? '#334155');
    $mColor = $isDark ? '#cbd5e1' : ($design['muted_color'] ?? '#64748b');
    $ruleColor = $isDark ? 'rgba(255,255,255,0.22)' : $pdfService->mixHex($primaryHex, '#ffffff', 0.86);
    $softBg = $isDark ? 'rgba(255,255,255,0.12)' : $pdfService->mixHex($accentHex, '#ffffff', 0.91);
    $softBorder = $isDark ? 'rgba(255,255,255,0.25)' : $pdfService->mixHex($accentHex, '#ffffff', 0.76);
    $subtleBg = $isDark ? 'rgba(255,255,255,0.10)' : '#f1f5f9';
    $subtleBorder = $isDark ? 'rgba(255,255,255,0.22)' : '#e2e8f0';
    $subtleText = $isDark ? '#e2e8f0' : '#475569';
    $nodeBorder = $primaryHex;
    $lineHex = $pdfService->mixHex($primaryHex, '#ffffff', 0.78);

    $headingStyle = match ($dividerStyle) {
        'none' => "font-family: {$hFont}; font-size: ".$fs(10.5)."; font-weight: bold; color: {$pColor}; margin: 0; padding: 0; border: none;",
        'accent-bar' => "font-family: {$hFont}; font-size: ".$fs(8.3)."; font-weight: bold; text-transform: uppercase; letter-spacing: 0.95pt; color: {$pColor}; margin: 0; padding: 0;",
        'top-rule' => "font-family: {$hFont}; font-size: ".$fs(8.3)."; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {$pColor}; margin: 0; padding: 0; border: none;",
        default => "font-family: {$hFont}; font-size: ".$fs(8.3)."; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {$pColor}; padding: 0 0 4.5pt 0; margin: 0; border-bottom: 0.75pt solid {$ruleColor};",
    };

    $allowInlinePageBreak = $allowInlinePageBreak ?? true;
    $hasTopRule = ($dividerStyle === 'top-rule') && ! $isFirst && ! $hideHeading && ! ($allowInlinePageBreak && $pageBreak);
    $sectionSpacerPt = round($sectionGap * 0.95, 1);
    $itemSpacerPt = round($itemGap * 0.95, 1);
    $headingGapPt = $dividerStyle === 'underline-thin' ? 8.5 : 7.5;
    $skillGroupGapPt = max(7.5, round($itemGap * 0.78, 1));
    $bulletDotColor = $isDark ? $aColor : $pdfService->mixHex($accentHex, '#94a3b8', 0.45);
@endphp

@if (($section['enabled'] ?? true) && ($type === 'summary' ? filled($section['content'] ?? '') : (filled($section['content'] ?? '') || count($items) > 0)))
    @if ($allowInlinePageBreak && $pageBreak)
        <pagebreak />
    @endif

    @if (! $isFirst && ! ($allowInlinePageBreak && $pageBreak))
        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
            <tr><td style="padding-top: {{ $sectionSpacerPt }}pt; font-size: 0; line-height: 0;"></td></tr>
        </table>
    @endif

    <div style="{{ $hasTopRule ? "border-top: 0.75pt solid {$ruleColor}; padding-top: ".round($sectionGap * 0.62, 1)."pt;" : '' }}">
        @unless ($hideHeading)
            @if ($dividerStyle === 'accent-bar')
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td width="3" style="width: 3pt; background-color: {{ $aColor }}; font-size: 0; line-height: 0;"></td>
                        <td width="7" style="width: 7pt; font-size: 0; line-height: 0;"></td>
                        <td style="{{ $headingStyle }}">{{ $section['title'] }}</td>
                    </tr>
                    <tr><td colspan="3" style="padding-top: {{ $headingGapPt }}pt; font-size: 0; line-height: 0;"></td></tr>
                </table>
            @else
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr><td style="{{ $headingStyle }}">{{ $section['title'] }}</td></tr>
                    <tr><td style="padding-top: {{ $headingGapPt }}pt; font-size: 0; line-height: 0;"></td></tr>
                </table>
            @endif
        @endunless

        @if ($type === 'summary')
            <div style="font-size: {{ $fs(8.7) }}; color: {{ $tColor }}; line-height: {{ $summaryLh ?? max(1.20, min(2.00, (float) ($design['summary_line_height'] ?? 1.62))) }};">
                {!! $schema->formatRichText($section['content'] ?? '') !!}
            </div>
        @else
            @if (filled($section['content'] ?? ''))
                <div style="font-size: {{ $fs(8.6) }}; color: {{ $tColor }}; line-height: {{ $lh }};">
                    {!! $schema->formatRichText($section['content'] ?? '') !!}
                </div>
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr><td style="padding-top: 6pt; font-size: 0; line-height: 0;"></td></tr>
                </table>
            @endif

            @if ($type === 'skills')
                @php
                    $effectiveStyle = ($inSidebar && $skillsStyle === 'grid-2') ? 'bullet-list' : $skillsStyle;
                @endphp

                @if ($effectiveStyle === 'grid-2')
                    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                        @foreach (array_chunk($items, 2) as $pIdx => $pair)
                            <tr>
                                @foreach ($pair as $idx => $item)
                                    <td width="50%" valign="top" style="padding-bottom: {{ $pIdx === count(array_chunk($items, 2)) - 1 ? '0' : '9pt' }}; {{ $idx === 0 ? 'padding-right: 11pt;' : 'padding-left: 11pt;' }}">
                                        @if (filled($item['category'] ?? ''))
                                            <div style="font-family: {{ $hFont }}; font-size: {{ $fs(8.3) }}; font-weight: bold; color: {{ $aColor }}; margin-bottom: 2.5pt;">{{ $item['category'] }}</div>
                                        @endif
                                        <div style="font-size: {{ $fs(8.0) }}; color: {{ $tColor }}; line-height: {{ $lh }};">{!! $schema->formatRichText($item['items'] ?? '') !!}</div>
                                    </td>
                                @endforeach
                                @if (count($pair) === 1)
                                    <td width="50%"></td>
                                @endif
                            </tr>
                        @endforeach
                    </table>
                @else
                    @foreach ($items as $iIdx => $item)
                        @php
                            $skillTags = $schema->splitTags($item['items'] ?? '');
                            $skillLines = $schema->splitLines($item['items'] ?? '');
                            $bulletItems = count($skillLines) > 1 ? $skillLines : $skillTags;
                            $level = max(5, min(100, (int) ($item['level'] ?? 80)));
                            $filledDots = (int) round($level / 20);
                            $isLast = $iIdx === count($items) - 1;
                        @endphp
                        <div style="page-break-inside: avoid;">
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td style="font-family: {{ $hFont }}; font-size: {{ $fs(8.1) }}; font-weight: bold; color: {{ $pColor }}; padding-bottom: 2.5pt;">{{ $item['category'] ?? '' }}</td>
                                    @if ($effectiveStyle === 'dots')
                                        <td align="right" style="white-space: nowrap; padding-bottom: 2.5pt;">
                                            @for ($d = 1; $d <= 5; $d++)
                                                <span style="font-size: {{ $fs(8.2) }}; color: {{ $d <= $filledDots ? ($isDark ? $aColor : $pColor) : ($isDark ? '#475569' : '#cbd5e1') }};">&#9679;</span>
                                            @endfor
                                        </td>
                                    @endif
                                </tr>
                            </table>

                            @if ($effectiveStyle === 'pills' && count($skillTags) > 0)
                                <div style="line-height: 1.75;">
                                    @foreach ($skillTags as $st)
                                        <span style="background-color: {{ $softBg }}; color: {{ $isDark ? '#ffffff' : $aColor }}; border: 0.5pt solid {{ $softBorder }}; font-size: {{ $fs(6.9) }}; font-weight: bold; padding: 1.5pt 4.5pt;">{{ $st }}</span>&nbsp;
                                    @endforeach
                                </div>
                            @elseif ($effectiveStyle === 'bullet-list' && count($bulletItems) > 0)
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                    @foreach ($bulletItems as $bIdx => $bi)
                                        <tr>
                                            <td width="9" valign="top" style="width: 9pt; font-size: {{ $fs(7.6) }}; line-height: {{ $lh }}; color: {{ $bulletDotColor }}; padding-bottom: {{ $bIdx === count($bulletItems) - 1 ? '0' : max(1, $bulletGap - 1).'pt' }};">&#8226;</td>
                                            <td valign="top" style="font-size: {{ $fs(7.7) }}; line-height: {{ $lh }}; color: {{ $tColor }}; padding-bottom: {{ $bIdx === count($bulletItems) - 1 ? '0' : max(1, $bulletGap - 1).'pt' }};">{{ $bi }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            @else
                                <div style="font-size: {{ $fs(7.75) }}; color: {{ $tColor }}; line-height: {{ round($lh + 0.04, 2) }};">{!! $schema->formatRichText($item['items'] ?? '') !!}</div>
                            @endif

                            @if ($effectiveStyle === 'bars')
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; margin-top: 3.5pt; background-color: {{ $isDark ? '#334155' : '#e2e8f0' }};">
                                    <tr>
                                        <td width="{{ $level }}%" style="background-color: {{ $aColor }}; padding-top: 3.5pt; font-size: 0; line-height: 0;"></td>
                                        @if ($level < 100)
                                            <td width="{{ 100 - $level }}%" style="padding-top: 3.5pt; font-size: 0; line-height: 0;"></td>
                                        @endif
                                    </tr>
                                </table>
                            @endif
                        </div>
                        @if (! $isLast)
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr><td style="padding-top: {{ $skillGroupGapPt }}pt; font-size: 0; line-height: 0;"></td></tr>
                            </table>
                        @endif
                    @endforeach
                @endif
            @else
                @foreach ($items as $iIdx => $item)
                    @php
                        $isLast = $iIdx === count($items) - 1;
                    @endphp

                    @if ($useTimeline)
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; page-break-inside: avoid;">
                            <tr>
                                <td width="13" style="width: 13pt; vertical-align: top; padding-top: 2.2pt; text-align: center; font-size: {{ $fs(7.6) }}; line-height: 1; color: {{ $nodeBorder }};">
                                    {!! $timelineVariant === 'solid' ? '&#9679;' : '&#9675;' !!}
                                </td>
                                <td style="vertical-align: top; padding-left: 7pt; padding-bottom: 1pt; border-left: 0.7pt solid {{ $lineHex }};">
                    @else
                        <div style="page-break-inside: avoid;">
                    @endif

                    @switch($type)
                        @case('experience')
                            @php
                                $dateRange = $schema->formatDateRange($item['start_date'] ?? '', $item['end_date'] ?? '', (bool) ($item['current'] ?? false), $dateFormat, $locale);
                                $bullets = $schema->splitLines($item['highlights'] ?? '');
                                $tags = $schema->splitTags($item['tags'] ?? '');
                                $titleColor = ($useTimeline && $timelineVariant === 'hollow') ? $aColor : $pColor;
                                $subColor = ($useTimeline && $timelineVariant === 'hollow') ? $pColor : $aColor;
                            @endphp
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td valign="top" style="font-family: {{ $hFont }}; font-size: {{ $fs(9.1) }}; font-weight: bold; color: {{ $titleColor }}; line-height: 1.28;">{{ $item['role'] ?: 'Poste' }}</td>
                                    @if ($dateRange !== '')
                                        <td valign="top" align="right" style="white-space: nowrap; font-size: {{ $fs(7.3) }}; color: {{ $mColor }}; padding-left: 10pt; padding-top: 0.5pt;">{{ $dateRange }}</td>
                                    @endif
                                </tr>
                            </table>
                            @if (filled($item['company'] ?? '') || filled($item['location'] ?? ''))
                                <div style="font-size: {{ $fs(8.0) }}; color: {{ $subColor }}; margin-top: 1.5pt; line-height: 1.3;">
                                    <strong>{{ $item['company'] }}</strong>@if (filled($item['company'] ?? '') && filled($item['location'] ?? ''))<span style="color: {{ $mColor }}; font-weight: normal;"> &middot; </span>@endif<span style="color: {{ $mColor }}; font-weight: normal;">{{ $item['location'] }}</span>
                                </div>
                            @endif
                            @if (filled($item['summary'] ?? ''))
                                <div style="font-size: {{ $fs(8.0) }}; color: {{ $tColor }}; margin-top: 3.5pt; line-height: {{ $lh }};">{!! $schema->formatRichText($item['summary'] ?? '') !!}</div>
                            @endif
                            @if (count($bullets) > 0)
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                    <tr><td colspan="2" style="padding-top: 4pt; font-size: 0; line-height: 0;"></td></tr>
                                    @foreach ($bullets as $bIdx => $b)
                                        <tr>
                                            <td width="9" valign="top" style="width: 9pt; font-size: {{ $fs(8.0) }}; line-height: {{ $lh }}; color: {{ $bulletDotColor }}; padding-bottom: {{ $bIdx === count($bullets) - 1 ? '0' : $bulletGap.'pt' }};">&#8226;</td>
                                            <td valign="top" style="font-size: {{ $fs(7.95) }}; line-height: {{ $lh }}; color: {{ $tColor }}; padding-bottom: {{ $bIdx === count($bullets) - 1 ? '0' : $bulletGap.'pt' }};">{!! $schema->formatRichText($b) !!}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif
                            @if (count($tags) > 0 && $tagsStyle !== 'hidden')
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                    <tr><td style="padding-top: 5pt; font-size: 0; line-height: 0;"></td></tr>
                                    <tr>
                                        <td>
                                            @if ($tagsStyle === 'text')
                                                <div style="font-size: {{ $fs(7.0) }}; color: {{ $mColor }}; line-height: 1.4;">{{ implode(' · ', $tags) }}</div>
                                            @elseif ($tagsStyle === 'pills')
                                                <div style="line-height: 1.65;">
                                                    @foreach ($tags as $tag)
                                                        <span style="background-color: {{ $softBg }}; color: {{ $isDark ? '#ffffff' : $aColor }}; border: 0.5pt solid {{ $softBorder }}; font-size: {{ $fs(6.6) }}; font-weight: bold; padding: 1pt 4pt;">{{ $tag }}</span>&nbsp;
                                                    @endforeach
                                                </div>
                                            @else
                                                <div style="line-height: 1.65;">
                                                    @foreach ($tags as $tag)
                                                        <span style="background-color: {{ $subtleBg }}; color: {{ $subtleText }}; border: 0.5pt solid {{ $subtleBorder }}; font-size: {{ $fs(6.6) }}; padding: 1pt 4.5pt;">{{ $tag }}</span>&nbsp;
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            @endif
                            @break

                        @case('education')
                            @php
                                $dateRange = $schema->formatDateRange($item['start_date'] ?? '', $item['end_date'] ?? '', (bool) ($item['current'] ?? false), $dateFormat, $locale);
                                $titleColor = ($useTimeline && $timelineVariant === 'hollow') ? $aColor : $pColor;
                                $subColor = ($useTimeline && $timelineVariant === 'hollow') ? $pColor : $aColor;
                            @endphp
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td valign="top" style="font-family: {{ $hFont }}; font-size: {{ $fs(8.85) }}; font-weight: bold; color: {{ $titleColor }}; line-height: 1.28;">{{ $item['degree'] ?: 'Diplôme' }}</td>
                                    @if ($dateRange !== '')
                                        <td valign="top" align="right" style="white-space: nowrap; font-size: {{ $fs(7.3) }}; color: {{ $mColor }}; padding-left: 10pt;">{{ $dateRange }}</td>
                                    @endif
                                </tr>
                            </table>
                            @if (filled($item['school'] ?? '') || filled($item['location'] ?? ''))
                                <div style="font-size: {{ $fs(7.95) }}; color: {{ $subColor }}; margin-top: 1.5pt; line-height: 1.32;">
                                    <strong>{{ $item['school'] }}</strong>@if (filled($item['school'] ?? '') && filled($item['location'] ?? ''))<span style="color: {{ $mColor }}; font-weight: normal;"> &middot; </span>@endif<span style="color: {{ $mColor }}; font-weight: normal;">{{ $item['location'] }}</span>
                                </div>
                            @endif
                            @if (filled($item['details'] ?? ''))
                                <div style="font-size: {{ $fs(7.8) }}; color: {{ $tColor }}; margin-top: 2.5pt; line-height: {{ $lh }};">{!! $schema->formatRichText($item['details'] ?? '') !!}</div>
                            @endif
                            @break

                        @case('languages')
                            @php
                                $level = max(5, min(100, (int) ($item['level'] ?? 80)));
                                $filledDots = (int) round($level / 20);
                            @endphp
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td valign="top">
                                        <div style="font-family: {{ $hFont }}; font-size: {{ $fs(8.2) }}; font-weight: bold; color: {{ $pColor }}; line-height: 1.28;">{{ $item['name'] }}</div>
                                        @if (filled($item['level_label'] ?? ''))
                                            <div style="font-size: {{ $fs(7.35) }}; color: {{ $mColor }}; margin-top: 1pt;">{{ $item['level_label'] }}</div>
                                        @endif
                                    </td>
                                    @if ($skillsStyle === 'dots' || $skillsStyle === 'bars')
                                        <td valign="middle" align="right" style="white-space: nowrap;">
                                            @for ($d = 1; $d <= 5; $d++)
                                                <span style="font-size: {{ $fs(8.2) }}; color: {{ $d <= $filledDots ? ($isDark ? $aColor : $pColor) : ($isDark ? '#475569' : '#cbd5e1') }};">&#9679;</span>
                                            @endfor
                                        </td>
                                    @endif
                                </tr>
                            </table>
                            @break

                        @case('projects')
                            @php $tags = $schema->splitTags($item['tags'] ?? ''); @endphp
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td valign="top" style="font-family: {{ $hFont }}; font-size: {{ $fs(8.95) }}; font-weight: bold; color: {{ $pColor }}; line-height: 1.28;">{{ $item['name'] ?: 'Projet' }}</td>
                                    @if (filled($item['date'] ?? ''))
                                        <td valign="top" align="right" style="white-space: nowrap; font-size: {{ $fs(7.3) }}; color: {{ $mColor }}; padding-left: 10pt;">{{ $item['date'] }}</td>
                                    @endif
                                </tr>
                            </table>
                            @if (filled($item['role'] ?? ''))
                                <div style="font-size: {{ $fs(7.95) }}; font-weight: bold; color: {{ $aColor }}; margin-top: 1.5pt; line-height: 1.3;">{{ $item['role'] }}</div>
                            @endif
                            @if (filled($item['impact'] ?? ''))
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                    <tr><td style="padding-top: 3.5pt; font-size: 0; line-height: 0;"></td></tr>
                                    <tr>
                                        <td style="background-color: {{ $isDark ? 'rgba(255,255,255,0.10)' : '#f8fafc' }}; border-left: 2pt solid {{ $aColor }}; padding: 3pt 7pt; font-size: {{ $fs(7.2) }}; font-weight: bold; color: {{ $pColor }}; line-height: 1.32;">{{ $item['impact'] }}</td>
                                    </tr>
                                </table>
                            @endif
                            @if (filled($item['description'] ?? ''))
                                <div style="font-size: {{ $fs(7.95) }}; color: {{ $tColor }}; margin-top: 3.5pt; line-height: {{ $lh }};">{!! $schema->formatRichText($item['description'] ?? '') !!}</div>
                            @endif
                            @if (count($tags) > 0 && $tagsStyle !== 'hidden')
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                    <tr><td style="padding-top: 5pt; font-size: 0; line-height: 0;"></td></tr>
                                    <tr>
                                        <td>
                                            @if ($tagsStyle === 'text')
                                                <div style="font-size: {{ $fs(7.0) }}; color: {{ $mColor }}; line-height: 1.4;">{{ implode(' · ', $tags) }}</div>
                                            @elseif ($tagsStyle === 'pills')
                                                <div style="line-height: 1.65;">
                                                    @foreach ($tags as $tag)
                                                        <span style="background-color: {{ $softBg }}; color: {{ $isDark ? '#ffffff' : $aColor }}; border: 0.5pt solid {{ $softBorder }}; font-size: {{ $fs(6.6) }}; font-weight: bold; padding: 1pt 4pt;">{{ $tag }}</span>&nbsp;
                                                    @endforeach
                                                </div>
                                            @else
                                                <div style="line-height: 1.65;">
                                                    @foreach ($tags as $tag)
                                                        <span style="background-color: {{ $subtleBg }}; color: {{ $subtleText }}; border: 0.5pt solid {{ $subtleBorder }}; font-size: {{ $fs(6.6) }}; padding: 1pt 4.5pt;">{{ $tag }}</span>&nbsp;
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            @endif
                            @break

                        @case('certifications')
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td valign="top" style="font-family: {{ $hFont }}; font-size: {{ $fs(8.05) }}; font-weight: bold; color: {{ $pColor }}; line-height: 1.3;">{{ $item['name'] }}</td>
                                    @if (filled($item['date'] ?? ''))
                                        <td valign="top" align="right" style="white-space: nowrap; font-size: {{ $fs(7.1) }}; color: {{ $mColor }}; padding-left: 6pt;">{{ $item['date'] }}</td>
                                    @endif
                                </tr>
                            </table>
                            @if (filled($item['issuer'] ?? '') || filled($item['credential_id'] ?? ''))
                                <div style="font-size: {{ $fs(7.35) }}; color: {{ $mColor }}; margin-top: 1.5pt; line-height: 1.32;">{{ $item['issuer'] }}@if (filled($item['credential_id'] ?? '')) &middot; ID: {{ $item['credential_id'] }}@endif</div>
                            @endif
                            @break

                        @case('references')
                            <div style="font-family: {{ $hFont }}; font-size: {{ $fs(8.25) }}; font-weight: bold; color: {{ $pColor }}; line-height: 1.28;">{{ $item['name'] }}</div>
                            @if (filled($item['role'] ?? ''))
                                <div style="font-size: {{ $fs(7.65) }}; color: {{ $aColor }}; margin-top: 1.5pt; line-height: 1.32;">{{ $item['role'] }}</div>
                            @endif
                            @if (filled($item['contact'] ?? ''))
                                <div style="font-size: {{ $fs(7.45) }}; color: {{ $mColor }}; margin-top: 1pt;">{{ $item['contact'] }}</div>
                            @endif
                            @break

                        @case('interests')
                            <div style="font-size: {{ $fs(7.95) }}; color: {{ $tColor }}; line-height: {{ $lh }};">
                                <strong style="color: {{ $pColor }};">{{ $item['label'] }}</strong>@if (filled($item['details'] ?? '')) — <span style="color: {{ $mColor }};">{{ $item['details'] }}</span>@endif
                            </div>
                            @break

                        @default
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td valign="top" style="font-family: {{ $hFont }}; font-size: {{ $fs(8.45) }}; font-weight: bold; color: {{ $pColor }}; line-height: 1.28;">{{ $item['title'] ?? $item['role'] ?? '' }}</td>
                                    @if (filled($item['date'] ?? ''))
                                        <td valign="top" align="right" style="white-space: nowrap; font-size: {{ $fs(7.2) }}; color: {{ $mColor }}; padding-left: 6pt;">{{ $item['date'] }}</td>
                                    @endif
                                </tr>
                            </table>
                            @if (filled($item['subtitle'] ?? $item['issuer'] ?? $item['publisher'] ?? $item['organization'] ?? ''))
                                <div style="font-size: {{ $fs(7.75) }}; color: {{ $aColor }}; margin-top: 1.5pt; line-height: 1.32;">{{ $item['subtitle'] ?? $item['issuer'] ?? $item['publisher'] ?? $item['organization'] }}</div>
                            @endif
                            @if (filled($item['description'] ?? $item['summary'] ?? ''))
                                <div style="font-size: {{ $fs(7.85) }}; color: {{ $tColor }}; margin-top: 2.5pt; line-height: {{ $lh }};">{!! $schema->formatRichText($item['description'] ?? $item['summary']) !!}</div>
                            @endif
                    @endswitch

                    @if ($useTimeline)
                                </td>
                            </tr>
                            @if (! $isLast)
                                <tr>
                                    <td width="13" style="width: 13pt; padding-top: {{ $itemSpacerPt }}pt; font-size: 0; line-height: 0;"></td>
                                    <td style="padding-top: {{ $itemSpacerPt }}pt; border-left: 0.7pt solid {{ $lineHex }}; font-size: 0; line-height: 0;"></td>
                                </tr>
                            @endif
                        </table>
                    @else
                        </div>
                        @if (! $isLast)
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr><td style="padding-top: {{ $itemSpacerPt }}pt; font-size: 0; line-height: 0;"></td></tr>
                            </table>
                        @endif
                    @endif
                @endforeach
            @endif
        @endif
    </div>
@endif
