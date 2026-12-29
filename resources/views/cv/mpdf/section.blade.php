@php
    $type = $section['type'] ?? 'custom';
    $items = array_values(array_filter($section['items'] ?? [], fn ($it) => (bool) ($it['enabled'] ?? true)));
    $dateFormat = $design['date_format'] ?? 'month_year';
    $skillsStyle = $design['skills_style'] ?? 'pills';
    $hideHeading = $hideHeading ?? false;
    $useTimeline = ($useTimeline ?? false) && in_array($type, ['experience', 'education', 'volunteering'], true);
    $timelineVariant = $timelineVariant ?? 'hollow';
    $inSidebar = $inSidebar ?? false;
    $isDark = $isDark ?? false;
    $sectionGap = (int) ($design['section_gap'] ?? 20);
    $itemGap = (int) ($design['item_gap'] ?? 12);
    $dividerStyle = $design['divider_style'] ?? 'underline-thin';
    $isFirst = $isFirst ?? false;
    $pageBreak = (bool) ($section['page_break_before'] ?? false);

    $pColor = $isDark ? '#ffffff' : ($design['primary_color'] ?? '#0d1118');
    $aColor = $isDark ? '#93c5fd' : ($design['accent_color'] ?? '#2563eb');
    $tColor = $isDark ? '#e2e8f0' : ($design['text_color'] ?? '#1f2937');
    $mColor = $isDark ? '#cbd5e1' : ($design['muted_color'] ?? '#5b6472');
    $ruleColor = $isDark ? 'rgba(255,255,255,0.22)' : $pdfService->mixHex($design['primary_color'] ?? '#0d1118', '#ffffff', 0.84);
    $softBg = $isDark ? 'rgba(255,255,255,0.12)' : $pdfService->mixHex($design['accent_color'] ?? '#2563eb', '#ffffff', 0.90);
    $softBorder = $isDark ? 'rgba(255,255,255,0.25)' : $pdfService->mixHex($design['accent_color'] ?? '#2563eb', '#ffffff', 0.72);
    $nodeBg = $timelineVariant === 'solid' ? ($design['primary_color'] ?? '#0f2942') : '#ffffff';
    $nodeBorder = $design['primary_color'] ?? '#0f172a';
    $lineHex = $pdfService->mixHex($design['primary_color'] ?? '#0f172a', '#ffffff', 0.58);

    $headingStyle = match ($dividerStyle) {
        'none' => "font-size: 10.6pt; font-weight: bold; color: {$pColor}; margin: 0 0 7pt 0; padding: 0; border: none;",
        'accent-bar' => "font-size: 8.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9pt; color: {$pColor}; margin: 0; padding: 0;",
        'top-rule' => "font-size: 8.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {$pColor}; margin: 0 0 7pt 0; padding: 0; border: none;",
        default => "font-size: 8.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1pt; color: {$pColor}; padding: 0 0 4pt 0; margin: 0 0 8pt 0; border-bottom: 0.75pt solid {$ruleColor};",
    };

    $allowInlinePageBreak = $allowInlinePageBreak ?? true;
    $hasTopRule = ($dividerStyle === 'top-rule') && ! $isFirst && ! $hideHeading && ! ($allowInlinePageBreak && $pageBreak);
    $topWrapStyle = $hasTopRule
        ? "border-top: 0.75pt solid {$ruleColor}; padding-top: ".round($sectionGap * 0.62)."pt; margin-top: ".round($sectionGap * 0.58)."pt;"
        : ($isFirst ? '' : 'margin-top: '.round($sectionGap * 0.76).'pt;');

    $itemPadBottom = round($itemGap * 0.82).'pt';
@endphp

@if (($section['enabled'] ?? true) && ($type === 'summary' ? filled($section['content'] ?? '') : (filled($section['content'] ?? '') || count($items) > 0)))
    @if ($allowInlinePageBreak && $pageBreak)
        <pagebreak />
    @endif

    @if (! $isFirst && ! ($allowInlinePageBreak && $pageBreak))
        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
            <tr><td style="height: {{ round($sectionGap * 0.78) }}pt; font-size: 1pt; line-height: 1;">&nbsp;</td></tr>
        </table>
    @endif

    <div style="{{ $hasTopRule ? "border-top: 0.75pt solid {$ruleColor}; padding-top: ".round($sectionGap * 0.58)."pt;" : '' }}">
        @unless ($hideHeading)
            @if ($dividerStyle === 'accent-bar')
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; page-break-after: avoid;">
                    <tr>
                        <td width="3" style="width: 3pt; background-color: {{ $aColor }}; font-size: 1pt;">&nbsp;</td>
                        <td width="7" style="width: 7pt; font-size: 1pt;">&nbsp;</td>
                        <td style="{{ $headingStyle }}">{{ $section['title'] }}</td>
                    </tr>
                    <tr><td colspan="3" style="height: 7pt; font-size: 1pt; line-height: 1;">&nbsp;</td></tr>
                </table>
            @else
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; page-break-after: avoid;">
                    <tr><td style="{{ str_replace('margin: 0 0 7pt 0;', 'margin: 0;', str_replace('margin: 0 0 8pt 0;', 'margin: 0;', $headingStyle)) }}">{{ $section['title'] }}</td></tr>
                    <tr><td style="height: 6pt; font-size: 1pt; line-height: 1;">&nbsp;</td></tr>
                </table>
            @endif
        @endunless

        @if ($type === 'summary')
            <div style="font-size: 8.8pt; color: {{ $tColor }}; line-height: 1.48;">
                {!! $schema->formatRichText($section['content'] ?? '') !!}
            </div>
        @else
            @if (filled($section['content'] ?? ''))
                <div style="font-size: 8.7pt; color: {{ $tColor }}; margin-bottom: 6pt;">
                    {!! $schema->formatRichText($section['content'] ?? '') !!}
                </div>
            @endif

            @if ($type === 'skills')
                @php
                    $effectiveStyle = ($inSidebar && $skillsStyle === 'grid-2') ? 'bullet-list' : $skillsStyle;
                @endphp

                @if ($effectiveStyle === 'grid-2')
                    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                        @foreach (array_chunk($items, 2) as $pair)
                            <tr>
                                @foreach ($pair as $idx => $item)
                                    <td width="50%" valign="top" style="padding-bottom: 8pt; {{ $idx === 0 ? 'padding-right: 10pt;' : 'padding-left: 10pt;' }}">
                                        @if (filled($item['category'] ?? ''))
                                            <div style="font-size: 8.4pt; font-weight: bold; color: {{ $aColor }}; margin-bottom: 2pt;">{{ $item['category'] }}</div>
                                        @endif
                                        <div style="font-size: 8.1pt; color: {{ $tColor }}; line-height: 1.38;">{!! $schema->formatRichText($item['items'] ?? '') !!}</div>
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
                        <div style="margin-bottom: 0; page-break-inside: avoid;">
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td style="font-size: 8.2pt; font-weight: bold; color: {{ $pColor }}; padding-bottom: 1.5pt;">{{ $item['category'] ?? '' }}</td>
                                    @if ($effectiveStyle === 'dots')
                                        <td align="right" style="white-space: nowrap; padding-bottom: 1.5pt;">
                                            @for ($d = 1; $d <= 5; $d++)
                                                <span style="font-size: 8.5pt; color: {{ $d <= $filledDots ? ($isDark ? $aColor : $pColor) : ($isDark ? '#475569' : '#cbd5e1') }};">&#9679;</span>
                                            @endfor
                                        </td>
                                    @endif
                                </tr>
                            </table>

                            @if ($effectiveStyle === 'pills' && count($skillTags) > 0)
                                <div style="margin-top: 2pt;">
                                    @foreach ($skillTags as $st)
                                        <span style="display: inline-block; background-color: {{ $softBg }}; color: {{ $isDark ? '#ffffff' : $aColor }}; border: 0.6pt solid {{ $softBorder }}; font-size: 7pt; font-weight: bold; padding: 1.5pt 5pt;">{{ $st }}</span>&nbsp;
                                    @endforeach
                                </div>
                            @elseif ($effectiveStyle === 'bullet-list' && count($bulletItems) > 0)
                                <ul style="margin: 1.5pt 0 0 11pt; padding: 0; font-size: 7.9pt; color: {{ $tColor }}; line-height: 1.38;">
                                    @foreach ($bulletItems as $bi)
                                        <li style="margin-bottom: 1.2pt;">{{ $bi }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <div style="font-size: 7.9pt; color: {{ $tColor }}; line-height: 1.38;">{!! $schema->formatRichText($item['items'] ?? '') !!}</div>
                            @endif

                            @if ($effectiveStyle === 'bars')
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; margin-top: 3pt; background-color: {{ $isDark ? '#334155' : '#e2e8f0' }}; height: 3.5pt;">
                                    <tr>
                                        <td width="{{ $level }}%" style="background-color: {{ $aColor }}; height: 3.5pt; font-size: 1pt;">&nbsp;</td>
                                        @if ($level < 100)
                                            <td width="{{ 100 - $level }}%" style="height: 3.5pt; font-size: 1pt;">&nbsp;</td>
                                        @endif
                                    </tr>
                                </table>
                            @endif
                        </div>
                        @if (! $isLast)
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr><td style="height: 6.5pt; font-size: 1pt; line-height: 1;">&nbsp;</td></tr>
                            </table>
                        @endif
                    @endforeach
                @endif
            @else
                @foreach ($items as $iIdx => $item)
                    @php
                        $isLast = $iIdx === count($items) - 1;
                        $bottomSpace = $isLast ? '0' : $itemPadBottom;
                    @endphp

                    @if ($useTimeline)
                        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; page-break-inside: avoid;">
                            <tr>
                                <td style="width: 14pt; vertical-align: top; padding-top: 2pt; text-align: center; font-size: 8.5pt; line-height: 1; color: {{ $nodeBorder }};">
                                    {!! $timelineVariant === 'solid' ? '&#9679;' : '&#9675;' !!}
                                </td>
                                <td style="vertical-align: top; padding-left: 5pt; padding-bottom: 1pt; border-left: 0.85pt solid {{ $lineHex }};">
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
                                    <td valign="top" style="font-size: 9pt; font-weight: bold; color: {{ $titleColor }};">{{ $item['role'] ?: 'Poste' }}</td>
                                    @if ($dateRange !== '')
                                        <td valign="top" align="right" style="white-space: nowrap; font-size: 7.4pt; color: {{ $mColor }}; padding-left: 8pt;">{{ $dateRange }}</td>
                                    @endif
                                </tr>
                            </table>
                            @if (filled($item['company'] ?? '') || filled($item['location'] ?? ''))
                                <div style="font-size: 8.2pt; color: {{ $subColor }}; margin-top: 1.5pt;">
                                    <strong>{{ $item['company'] }}</strong>@if (filled($item['company'] ?? '') && filled($item['location'] ?? '')), @endif<span style="color: {{ $mColor }}; font-weight: normal;">{{ $item['location'] }}</span>
                                </div>
                            @endif
                            @if (filled($item['summary'] ?? ''))
                                <div style="font-size: 8.2pt; color: {{ $tColor }}; margin-top: 3pt; line-height: 1.4;">{!! $schema->formatRichText($item['summary'] ?? '') !!}</div>
                            @endif
                            @if (count($bullets) > 0)
                                <ul style="margin: 3.5pt 0 0 12pt; padding: 0; font-size: 8.1pt; color: {{ $tColor }}; line-height: 1.42;">
                                    @foreach ($bullets as $b)
                                        <li style="margin-bottom: 1.8pt;">{!! $schema->formatRichText($b) !!}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if (count($tags) > 0)
                                <div style="margin-top: 4pt;">
                                    @foreach ($tags as $tag)
                                        <span style="background-color: {{ $softBg }}; color: {{ $isDark ? '#ffffff' : $aColor }}; border: 0.5pt solid {{ $softBorder }}; font-size: 6.8pt; font-weight: bold; padding: 1pt 4pt;">{{ $tag }}</span>&nbsp;
                                    @endforeach
                                </div>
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
                                    <td valign="top" style="font-size: 8.9pt; font-weight: bold; color: {{ $titleColor }};">{{ $item['degree'] ?: 'Diplôme' }}</td>
                                    @if ($dateRange !== '')
                                        <td valign="top" align="right" style="white-space: nowrap; font-size: 7.4pt; color: {{ $mColor }}; padding-left: 8pt;">{{ $dateRange }}</td>
                                    @endif
                                </tr>
                            </table>
                            @if (filled($item['school'] ?? '') || filled($item['location'] ?? ''))
                                <div style="font-size: 8.1pt; color: {{ $subColor }}; margin-top: 1.5pt;">
                                    <strong>{{ $item['school'] }}</strong>@if (filled($item['school'] ?? '') && filled($item['location'] ?? '')), @endif<span style="color: {{ $mColor }}; font-weight: normal;">{{ $item['location'] }}</span>
                                </div>
                            @endif
                            @if (filled($item['details'] ?? ''))
                                <div style="font-size: 7.9pt; color: {{ $tColor }}; margin-top: 2pt;">{!! $schema->formatRichText($item['details'] ?? '') !!}</div>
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
                                        <span style="font-size: 8.3pt; font-weight: bold; color: {{ $pColor }};">{{ $item['name'] }}</span>
                                        @if (filled($item['level_label'] ?? ''))
                                            <div style="font-size: 7.4pt; color: {{ $mColor }};">{{ $item['level_label'] }}</div>
                                        @endif
                                    </td>
                                    @if ($skillsStyle === 'dots' || $skillsStyle === 'bars')
                                        <td valign="middle" align="right" style="white-space: nowrap;">
                                            @for ($d = 1; $d <= 5; $d++)
                                                <span style="font-size: 8.5pt; color: {{ $d <= $filledDots ? ($isDark ? $aColor : $pColor) : ($isDark ? '#475569' : '#cbd5e1') }};">&#9679;</span>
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
                                    <td valign="top" style="font-size: 8.9pt; font-weight: bold; color: {{ $pColor }};">{{ $item['name'] ?: 'Projet' }}</td>
                                    @if (filled($item['date'] ?? ''))
                                        <td valign="top" align="right" style="white-space: nowrap; font-size: 7.4pt; color: {{ $mColor }}; padding-left: 8pt;">{{ $item['date'] }}</td>
                                    @endif
                                </tr>
                            </table>
                            @if (filled($item['role'] ?? ''))
                                <div style="font-size: 8.1pt; font-weight: bold; color: {{ $aColor }}; margin-top: 1pt;">{{ $item['role'] }}</div>
                            @endif
                            @if (filled($item['impact'] ?? ''))
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; margin-top: 3pt; margin-bottom: 1pt;">
                                    <tr>
                                        <td style="background-color: {{ $isDark ? 'rgba(255,255,255,0.10)' : '#f8fafc' }}; border-left: 2pt solid {{ $aColor }}; padding: 2.5pt 6pt; font-size: 7.3pt; font-weight: bold; color: {{ $pColor }};">{{ $item['impact'] }}</td>
                                    </tr>
                                </table>
                            @endif
                            @if (filled($item['description'] ?? ''))
                                <div style="font-size: 8.1pt; color: {{ $tColor }}; margin-top: 3pt; line-height: 1.4;">{!! $schema->formatRichText($item['description'] ?? '') !!}</div>
                            @endif
                            @if (count($tags) > 0)
                                <div style="margin-top: 4pt;">
                                    @foreach ($tags as $tag)
                                        <span style="background-color: {{ $softBg }}; color: {{ $isDark ? '#ffffff' : $aColor }}; border: 0.5pt solid {{ $softBorder }}; font-size: 6.8pt; font-weight: bold; padding: 1pt 4pt;">{{ $tag }}</span>&nbsp;
                                    @endforeach
                                </div>
                            @endif
                            @break

                        @case('certifications')
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td valign="top" style="font-size: 8.3pt; font-weight: bold; color: {{ $pColor }};">{{ $item['name'] }}</td>
                                    @if (filled($item['date'] ?? ''))
                                        <td valign="top" align="right" style="white-space: nowrap; font-size: 7.3pt; color: {{ $mColor }}; padding-left: 6pt;">{{ $item['date'] }}</td>
                                    @endif
                                </tr>
                            </table>
                            @if (filled($item['issuer'] ?? '') || filled($item['credential_id'] ?? ''))
                                <div style="font-size: 7.5pt; color: {{ $mColor }}; margin-top: 1pt;">{{ $item['issuer'] }}@if (filled($item['credential_id'] ?? '')) · ID: {{ $item['credential_id'] }}@endif</div>
                            @endif
                            @break

                        @case('references')
                            <div style="font-size: 8.3pt; font-weight: bold; color: {{ $pColor }};">{{ $item['name'] }}</div>
                            @if (filled($item['role'] ?? ''))
                                <div style="font-size: 7.7pt; color: {{ $aColor }}; margin-top: 1pt;">{{ $item['role'] }}</div>
                            @endif
                            @if (filled($item['contact'] ?? ''))
                                <div style="font-size: 7.5pt; color: {{ $mColor }}; margin-top: 1pt;">{{ $item['contact'] }}</div>
                            @endif
                            @break

                        @case('interests')
                            <div style="font-size: 8.1pt; color: {{ $tColor }};">
                                <strong style="color: {{ $pColor }};">{{ $item['label'] }}</strong>@if (filled($item['details'] ?? '')) — <span style="color: {{ $mColor }};">{{ $item['details'] }}</span>@endif
                            </div>
                            @break

                        @default
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr>
                                    <td valign="top" style="font-size: 8.6pt; font-weight: bold; color: {{ $pColor }};">{{ $item['title'] ?? $item['role'] ?? '' }}</td>
                                    @if (filled($item['date'] ?? ''))
                                        <td valign="top" align="right" style="white-space: nowrap; font-size: 7.3pt; color: {{ $mColor }}; padding-left: 6pt;">{{ $item['date'] }}</td>
                                    @endif
                                </tr>
                            </table>
                            @if (filled($item['subtitle'] ?? $item['issuer'] ?? $item['publisher'] ?? $item['organization'] ?? ''))
                                <div style="font-size: 8pt; color: {{ $aColor }}; margin-top: 1pt;">{{ $item['subtitle'] ?? $item['issuer'] ?? $item['publisher'] ?? $item['organization'] }}</div>
                            @endif
                            @if (filled($item['description'] ?? $item['summary'] ?? ''))
                                <div style="font-size: 8pt; color: {{ $tColor }}; margin-top: 2.5pt; line-height: 1.4;">{!! $schema->formatRichText($item['description'] ?? $item['summary']) !!}</div>
                            @endif
                    @endswitch

                    @if ($useTimeline)
                                </td>
                            </tr>
                            @if (! $isLast)
                                <tr>
                                    <td style="width: 14pt; font-size: 1pt; line-height: 1;">&nbsp;</td>
                                    <td style="height: {{ $bottomSpace }}; border-left: 0.85pt solid {{ $lineHex }}; font-size: 1pt; line-height: 1;">&nbsp;</td>
                                </tr>
                            @endif
                        </table>
                    @else
                        </div>
                        @if (! $isLast)
                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <tr><td style="height: {{ $bottomSpace }}; font-size: 1pt; line-height: 1;">&nbsp;</td></tr>
                            </table>
                        @endif
                    @endif
                @endforeach
            @endif
        @endif
    </div>
@endif
