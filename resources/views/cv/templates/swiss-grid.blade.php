<div class="{{ $sheetClasses }}">
    <header class="cv-swiss-header">
        <div>
            @if ($showPhoto)
                <img src="{{ $photoUrl }}" alt="{{ $basics['full_name'] }}" class="cv-photo cv-photo--{{ $photoShape }}" style="width:66px; height:66px; margin-bottom:10px; border:1px solid rgba(0,0,0,0.1);">
            @endif
            @include('cv.partials.contact-list', ['basics' => $basics, 'design' => $design, 'schema' => $schema, 'stack' => true])
        </div>
        <div>
            <h1 class="cv-name">{{ $basics['full_name'] ?: 'Votre Nom' }}</h1>
            @if (filled($basics['headline'] ?? ''))
                <div class="cv-headline">{{ $basics['headline'] }}</div>
            @endif
            @if (filled($basics['tagline'] ?? ''))
                <p class="cv-item-meta" style="margin-top:5px;">{{ $basics['tagline'] }}</p>
            @endif
        </div>
    </header>

    @foreach ($sections as $section)
        @php
            $sItems = array_values(array_filter($section['items'] ?? [], fn ($it) => (bool) ($it['enabled'] ?? true)));
            $hasContent = $section['type'] === 'summary' ? filled($section['content'] ?? '') : (filled($section['content'] ?? '') || count($sItems) > 0);
            $isLongList = in_array($section['type'], ['experience', 'projects', 'publications'], true) && count($sItems) > 2;
            $pageBreak = (bool) ($section['page_break_before'] ?? false);
        @endphp
        @if ($hasContent)
            <div class="cv-swiss-row {{ $isLongList ? 'cv-swiss-row--flow' : '' }} {{ $pageBreak ? 'cv-page-break' : '' }}">
                <div class="cv-swiss-label">{{ $section['title'] }}</div>
                <div style="min-width:0;">
                    @include('cv.partials.section-content', [
                        'section' => array_merge($section, ['page_break_before' => false]),
                        'design' => $design,
                        'locale' => $locale,
                        'schema' => $schema,
                        'hideHeading' => true,
                    ])
                </div>
            </div>
        @endif
    @endforeach
</div>
