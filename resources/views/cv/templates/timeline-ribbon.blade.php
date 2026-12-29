<div class="{{ $sheetClasses }}">
    <header class="cv-tr-header">
        @if ($showPhoto)
            <div class="cv-tr-photo-col">
                <img src="{{ $photoUrl }}" alt="{{ $basics['full_name'] }}">
            </div>
        @endif

        <div class="cv-tr-intro">
            <h1 class="cv-name">{{ $basics['full_name'] ?: 'Votre Nom' }}</h1>
            @if (filled($basics['headline'] ?? ''))
                <div class="cv-headline">{{ $basics['headline'] }}</div>
            @endif
            @if ($summarySection)
                <p class="cv-tr-summary">{!! $schema->formatRichText($summarySection['content'] ?? '') !!}</p>
            @elseif (filled($basics['tagline'] ?? ''))
                <p class="cv-tr-summary">{{ $basics['tagline'] }}</p>
            @endif
        </div>
    </header>

    @php
        $socialPlacement = $design['social_links_placement'] ?? 'ribbon';
        $hasSocials = filled($schema->safeUrl($basics['website'] ?? '')) || collect($basics['links'] ?? [])->contains(fn ($l) => filled($schema->safeUrl($l['url'] ?? '')));
    @endphp
    <div class="cv-tr-ribbon">
        @include('cv.partials.contact-list', [
            'basics' => $basics,
            'design' => $design,
            'schema' => $schema,
            'stack' => false,
            'mode' => $socialPlacement === 'sidebar' ? 'core' : 'all',
        ])
    </div>

    <div class="cv-tr-body">
        <aside class="cv-sidebar {{ $isDarkSidebar ? 'cv-is-dark' : '' }}">
            @if ($socialPlacement === 'sidebar' && $hasSocials)
                <section class="cv-section cv-sidebar-socials">
                    <h2 class="cv-section-title">{{ $schema->uiStrings($locale)['social_links'] }}</h2>
                    @include('cv.partials.contact-list', [
                        'basics' => $basics,
                        'design' => array_merge($design, ['show_icons' => true]),
                        'schema' => $schema,
                        'stack' => true,
                        'mode' => 'social',
                    ])
                </section>
            @endif
            @foreach ($sidebarSections as $section)
                @include('cv.partials.section-content', [
                    'section' => $section,
                    'design' => $design,
                    'locale' => $locale,
                    'schema' => $schema,
                    'inSidebar' => true,
                ])
            @endforeach
        </aside>

        <main class="cv-main">
            @foreach ($bodyMainSections as $section)
                @include('cv.partials.section-content', [
                    'section' => $section,
                    'design' => $design,
                    'locale' => $locale,
                    'schema' => $schema,
                    'useTimeline' => true,
                    'timelineVariant' => 'hollow',
                ])
            @endforeach
        </main>
    </div>
</div>
