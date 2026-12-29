@php
    $type = $section['type'] ?? 'custom';
    $items = array_values(array_filter($section['items'] ?? [], fn ($it) => (bool) ($it['enabled'] ?? true)));
    $dateFormat = $design['date_format'] ?? 'month_year';
    $skillsStyle = $design['skills_style'] ?? 'pills';
    $tagsStyle = $design['tags_style'] ?? 'subtle';
    $hideHeading = $hideHeading ?? false;
    $useTimeline = ($useTimeline ?? false) && in_array($type, ['experience', 'education', 'volunteering'], true);
    $timelineVariant = $timelineVariant ?? 'hollow'; // hollow | solid
    $inSidebar = $inSidebar ?? false;
    $pageBreak = (bool) ($section['page_break_before'] ?? false);
@endphp

@if (($section['enabled'] ?? true) && ($type === 'summary' ? filled($section['content'] ?? '') : (filled($section['content'] ?? '') || count($items) > 0)))
    <section class="cv-section {{ $pageBreak ? 'cv-page-break' : '' }}">
        @unless ($hideHeading)
            <h2 class="cv-section-title">{{ $section['title'] }}</h2>
        @endunless

        @if ($type === 'summary')
            <p class="cv-summary-text">{!! $schema->formatRichText($section['content'] ?? '') !!}</p>
        @else
            @if (filled($section['content'] ?? ''))
                <p class="cv-summary-text" style="margin-bottom: 8px;">{!! $schema->formatRichText($section['content'] ?? '') !!}</p>
            @endif

            @if ($type === 'skills')
                @php
                    $effectiveSkillsStyle = ($inSidebar && $skillsStyle === 'grid-2') ? 'bullet-list' : $skillsStyle;
                @endphp
                <div class="{{ $effectiveSkillsStyle === 'grid-2' ? 'cv-skills-grid-2' : ($effectiveSkillsStyle === 'bullet-list' ? 'cv-skills-bullets' : '') }}">
                    @foreach ($items as $item)
                        @php
                            $skillTags = $schema->splitTags($item['items'] ?? '');
                            $skillLines = $schema->splitLines($item['items'] ?? '');
                            $bulletItems = count($skillLines) > 1 ? $skillLines : $skillTags;
                            $level = max(5, min(100, (int) ($item['level'] ?? 80)));
                            $filledDots = (int) round($level / 20);
                        @endphp
                        <div class="cv-skill-row">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:6px;">
                                @if (filled($item['category'] ?? ''))
                                    <div class="cv-skill-cat">{{ $item['category'] }}</div>
                                @endif
                                @if ($effectiveSkillsStyle === 'dots')
                                    <span class="cv-dots">
                                        @for ($d = 1; $d <= 5; $d++)
                                            <span class="cv-dot {{ $d <= $filledDots ? 'cv-dot--on' : '' }}"></span>
                                        @endfor
                                    </span>
                                @endif
                            </div>

                            @if ($effectiveSkillsStyle === 'pills' && count($skillTags) > 0)
                                <div class="cv-tags" style="margin-top:3px;">
                                    @foreach ($skillTags as $st)
                                        <span class="cv-tag">{{ $st }}</span>
                                    @endforeach
                                </div>
                            @elseif ($effectiveSkillsStyle === 'bullet-list' && count($bulletItems) > 0)
                                <ul class="cv-skill-ul">
                                    @foreach ($bulletItems as $bi)
                                        <li>{{ $bi }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="cv-skill-text">{!! $schema->formatRichText($item['items'] ?? '') !!}</div>
                            @endif

                            @if ($effectiveSkillsStyle === 'bars')
                                <div class="cv-bar-track"><div class="cv-bar-fill" style="width: {{ $level }}%;"></div></div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="{{ $useTimeline ? 'cv-timeline '.($timelineVariant === 'solid' ? 'cv-timeline--solid' : 'cv-timeline-role-accent') : '' }}">
                    @foreach ($items as $item)
                        @switch($type)
                            @case('experience')
                                @php
                                    $dateRange = $schema->formatDateRange($item['start_date'] ?? '', $item['end_date'] ?? '', (bool) ($item['current'] ?? false), $dateFormat, $locale);
                                    $bullets = $schema->splitLines($item['highlights'] ?? '');
                                    $tags = $schema->splitTags($item['tags'] ?? '');
                                    $safeUrl = $schema->safeUrl($item['url'] ?? '');
                                @endphp
                                <div class="cv-item">
                                    <div class="cv-item-header">
                                        <div class="cv-item-title">{{ $item['role'] ?: 'Poste' }}</div>
                                        @if ($dateRange !== '')
                                            <div class="cv-item-date">{{ $dateRange }}</div>
                                        @endif
                                    </div>
                                    @if (filled($item['company'] ?? '') || filled($item['location'] ?? ''))
                                        <div class="cv-item-subtitle">@if ($safeUrl && filled($item['company'] ?? ''))<a href="{{ $safeUrl }}" target="_blank" rel="noopener">{{ $item['company'] }}</a>@else{{ $item['company'] }}@endif@if (filled($item['company'] ?? '') && filled($item['location'] ?? '')), @endif<span style="font-weight:500; opacity:0.86;">{{ $item['location'] }}</span></div>
                                    @endif
                                    @if (filled($item['summary'] ?? ''))
                                        <p class="cv-item-desc">{!! $schema->formatRichText($item['summary'] ?? '') !!}</p>
                                    @endif
                                    @if (count($bullets) > 0)
                                        <ul class="cv-bullets">
                                            @foreach ($bullets as $b)
                                                <li>{!! $schema->formatRichText($b) !!}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if (count($tags) > 0 && $tagsStyle !== 'hidden')
                                        @if ($tagsStyle === 'text')
                                            <div class="cv-tags cv-tags--text">{{ implode(' · ', $tags) }}</div>
                                        @else
                                            <div class="cv-tags {{ $tagsStyle === 'subtle' ? 'cv-tags--subtle' : '' }}">
                                                @foreach ($tags as $tag)
                                                    <span class="cv-tag">{{ $tag }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    @endif
                                </div>
                                @break

                            @case('education')
                                @php
                                    $dateRange = $schema->formatDateRange($item['start_date'] ?? '', $item['end_date'] ?? '', (bool) ($item['current'] ?? false), $dateFormat, $locale);
                                @endphp
                                <div class="cv-item">
                                    <div class="cv-item-header">
                                        <div class="cv-item-title">{{ $item['degree'] ?: 'Diplôme' }}</div>
                                        @if ($dateRange !== '')
                                            <div class="cv-item-date">{{ $dateRange }}</div>
                                        @endif
                                    </div>
                                    @if (filled($item['school'] ?? '') || filled($item['location'] ?? ''))
                                        <div class="cv-item-subtitle">{{ $item['school'] }}@if (filled($item['school'] ?? '') && filled($item['location'] ?? '')), @endif<span style="font-weight:500; opacity:0.86;">{{ $item['location'] }}</span></div>
                                    @endif
                                    @if (filled($item['details'] ?? ''))
                                        <p class="cv-item-desc">{!! $schema->formatRichText($item['details'] ?? '') !!}</p>
                                    @endif
                                </div>
                                @break

                            @case('languages')
                                @php
                                    $level = max(5, min(100, (int) ($item['level'] ?? 80)));
                                    $filledDots = (int) round($level / 20);
                                @endphp
                                <div class="cv-lang-row">
                                    <div>
                                        <span class="cv-item-title" style="font-size:0.95em;">{{ $item['name'] }}</span>
                                        @if (filled($item['level_label'] ?? ''))
                                            <div class="cv-item-meta" style="margin-top:1px;">{{ $item['level_label'] }}</div>
                                        @endif
                                    </div>
                                    @if ($skillsStyle === 'dots' || $skillsStyle === 'bars')
                                        <span class="cv-dots">
                                            @for ($d = 1; $d <= 5; $d++)
                                                <span class="cv-dot {{ $d <= $filledDots ? 'cv-dot--on' : '' }}"></span>
                                            @endfor
                                        </span>
                                    @endif
                                </div>
                                @break

                            @case('projects')
                                @php
                                    $safeUrl = $schema->safeUrl($item['url'] ?? '');
                                    $tags = $schema->splitTags($item['tags'] ?? '');
                                @endphp
                                <div class="cv-item">
                                    <div class="cv-item-header">
                                        <div class="cv-item-title">
                                            @if ($safeUrl)
                                                <a href="{{ $safeUrl }}" target="_blank" rel="noopener">{{ $item['name'] ?: 'Projet' }}</a>
                                            @else
                                                {{ $item['name'] ?: 'Projet' }}
                                            @endif
                                        </div>
                                        @if (filled($item['date'] ?? ''))
                                            <div class="cv-item-date">{{ $item['date'] }}</div>
                                        @endif
                                    </div>
                                    @if (filled($item['role'] ?? ''))
                                        <div class="cv-item-subtitle">{{ $item['role'] }}</div>
                                    @endif
                                    @if (filled($item['impact'] ?? ''))
                                        <div class="cv-impact">{{ $item['impact'] }}</div>
                                    @endif
                                    @if (filled($item['description'] ?? ''))
                                        <p class="cv-item-desc">{!! $schema->formatRichText($item['description'] ?? '') !!}</p>
                                    @endif
                                    @if (count($tags) > 0 && $tagsStyle !== 'hidden')
                                        @if ($tagsStyle === 'text')
                                            <div class="cv-tags cv-tags--text">{{ implode(' · ', $tags) }}</div>
                                        @else
                                            <div class="cv-tags {{ $tagsStyle === 'subtle' ? 'cv-tags--subtle' : '' }}">
                                                @foreach ($tags as $tag)
                                                    <span class="cv-tag">{{ $tag }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    @endif
                                </div>
                                @break

                            @case('certifications')
                                @php $safeUrl = $schema->safeUrl($item['url'] ?? ''); @endphp
                                <div class="cv-item" style="margin-bottom:8px;">
                                    <div class="cv-item-header">
                                        <div class="cv-item-title" style="font-size:0.9em;">
                                            @if ($safeUrl)
                                                <a href="{{ $safeUrl }}" target="_blank" rel="noopener">{{ $item['name'] }}</a>
                                            @else
                                                {{ $item['name'] }}
                                            @endif
                                        </div>
                                        @if (filled($item['date'] ?? ''))
                                            <div class="cv-item-date">{{ $item['date'] }}</div>
                                        @endif
                                    </div>
                                    @if (filled($item['issuer'] ?? '') || filled($item['credential_id'] ?? ''))
                                        <div class="cv-item-meta">
                                            {{ $item['issuer'] }}
                                            @if (filled($item['credential_id'] ?? ''))
                                                <span> · ID: {{ $item['credential_id'] }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                @break

                            @case('publications')
                                @php $safeUrl = $schema->safeUrl($item['url'] ?? ''); @endphp
                                <div class="cv-item">
                                    <div class="cv-item-header">
                                        <div class="cv-item-title" style="font-size:0.92em;">
                                            @if ($safeUrl)
                                                <a href="{{ $safeUrl }}" target="_blank" rel="noopener">{{ $item['title'] }}</a>
                                            @else
                                                {{ $item['title'] }}
                                            @endif
                                        </div>
                                        @if (filled($item['date'] ?? ''))
                                            <div class="cv-item-date">{{ $item['date'] }}</div>
                                        @endif
                                    </div>
                                    @if (filled($item['publisher'] ?? ''))
                                        <div class="cv-item-subtitle">{{ $item['publisher'] }}</div>
                                    @endif
                                    @if (filled($item['summary'] ?? ''))
                                        <p class="cv-item-desc">{!! $schema->formatRichText($item['summary'] ?? '') !!}</p>
                                    @endif
                                </div>
                                @break

                            @case('awards')
                                <div class="cv-item" style="margin-bottom:8px;">
                                    <div class="cv-item-header">
                                        <div class="cv-item-title" style="font-size:0.9em;">{{ $item['title'] }}</div>
                                        @if (filled($item['date'] ?? ''))
                                            <div class="cv-item-date">{{ $item['date'] }}</div>
                                        @endif
                                    </div>
                                    @if (filled($item['issuer'] ?? ''))
                                        <div class="cv-item-meta">{{ $item['issuer'] }}</div>
                                    @endif
                                    @if (filled($item['summary'] ?? ''))
                                        <p class="cv-item-desc">{!! $schema->formatRichText($item['summary'] ?? '') !!}</p>
                                    @endif
                                </div>
                                @break

                            @case('volunteering')
                                @php
                                    $dateRange = $schema->formatDateRange($item['start_date'] ?? '', $item['end_date'] ?? '', (bool) ($item['current'] ?? false), $dateFormat, $locale);
                                @endphp
                                <div class="cv-item">
                                    <div class="cv-item-header">
                                        <div class="cv-item-title">{{ $item['role'] }}</div>
                                        @if ($dateRange !== '')
                                            <div class="cv-item-date">{{ $dateRange }}</div>
                                        @endif
                                    </div>
                                    @if (filled($item['organization'] ?? ''))
                                        <div class="cv-item-subtitle">{{ $item['organization'] }}</div>
                                    @endif
                                    @if (filled($item['summary'] ?? ''))
                                        <p class="cv-item-desc">{!! $schema->formatRichText($item['summary'] ?? '') !!}</p>
                                    @endif
                                </div>
                                @break

                            @case('interests')
                                <div class="cv-item" style="margin-bottom:5px;">
                                    <span class="cv-item-title" style="font-size:0.88em;">{{ $item['label'] }}</span>
                                    @if (filled($item['details'] ?? ''))
                                        <span class="cv-item-meta"> — {{ $item['details'] }}</span>
                                    @endif
                                </div>
                                @break

                            @case('references')
                                <div class="cv-item" style="margin-bottom:8px;">
                                    <div class="cv-item-title" style="font-size:0.9em;">{{ $item['name'] }}</div>
                                    @if (filled($item['role'] ?? ''))
                                        <div class="cv-item-subtitle">{{ $item['role'] }}</div>
                                    @endif
                                    @if (filled($item['contact'] ?? ''))
                                        <div class="cv-item-meta">{{ $item['contact'] }}</div>
                                    @endif
                                    @if (filled($item['note'] ?? ''))
                                        <p class="cv-item-desc">{!! $schema->formatRichText($item['note'] ?? '') !!}</p>
                                    @endif
                                </div>
                                @break

                            @default
                                @php $safeUrl = $schema->safeUrl($item['url'] ?? ''); @endphp
                                <div class="cv-item">
                                    <div class="cv-item-header">
                                        <div class="cv-item-title">
                                            @if ($safeUrl)
                                                <a href="{{ $safeUrl }}" target="_blank" rel="noopener">{{ $item['title'] }}</a>
                                            @else
                                                {{ $item['title'] }}
                                            @endif
                                        </div>
                                        @if (filled($item['date'] ?? ''))
                                            <div class="cv-item-date">{{ $item['date'] }}</div>
                                        @endif
                                    </div>
                                    @if (filled($item['subtitle'] ?? ''))
                                        <div class="cv-item-subtitle">{{ $item['subtitle'] }}</div>
                                    @endif
                                    @if (filled($item['description'] ?? ''))
                                        <p class="cv-item-desc">{!! $schema->formatRichText($item['description'] ?? '') !!}</p>
                                    @endif
                                </div>
                        @endswitch
                    @endforeach
                </div>
            @endif
        @endif
    </section>
@endif
