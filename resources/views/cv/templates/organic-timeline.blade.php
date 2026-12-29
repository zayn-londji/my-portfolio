<div class="{{ $sheetClasses }}">
    <header class="cv-ot-header">
        @if ($showPhoto)
            <img src="{{ $photoUrl }}" alt="{{ $basics['full_name'] }}" class="cv-photo cv-photo--{{ $photoShape }}" style="width:106px; height:120px; border:2px solid rgba(15,23,42,0.08);">
        @endif
        <div style="min-width:0; flex:1;">
            <h1 class="cv-name">{{ $basics['full_name'] ?: 'Votre Nom' }}</h1>
            @if (filled($basics['headline'] ?? ''))
                <div class="cv-headline">{{ $basics['headline'] }}</div>
            @endif
            @if ($summarySection)
                <p class="cv-ot-summary">{!! $schema->formatRichText($summarySection['content'] ?? '') !!}</p>
            @elseif (filled($basics['tagline'] ?? ''))
                <p class="cv-ot-summary">{{ $basics['tagline'] }}</p>
            @endif
        </div>
    </header>

    <div class="cv-ot-body">
        <aside class="cv-sidebar {{ $isDarkSidebar ? 'cv-is-dark' : '' }}">
            @php
                $socialPlacement = $design['social_links_placement'] ?? 'ribbon';
                $hasSocials = filled($schema->safeUrl($basics['website'] ?? '')) || collect($basics['links'] ?? [])->contains(fn ($l) => filled($schema->safeUrl($l['url'] ?? '')));
            @endphp
            <div class="cv-section">
                <h2 class="cv-section-title">{{ $ui['contact'] }}</h2>
                @include('cv.partials.contact-list', ['basics' => $basics, 'design' => $design, 'schema' => $schema, 'stack' => true, 'mode' => ($socialPlacement === 'sidebar' && $hasSocials) ? 'core' : 'all'])
            </div>
            @if ($socialPlacement === 'sidebar' && $hasSocials)
                <section class="cv-section cv-sidebar-socials">
                    <h2 class="cv-section-title">{{ $ui['social_links'] }}</h2>
                    @include('cv.partials.contact-list', ['basics' => $basics, 'design' => array_merge($design, ['show_icons' => true]), 'schema' => $schema, 'stack' => true, 'mode' => 'social'])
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
                    'timelineVariant' => 'solid',
                ])
            @endforeach
        </main>
    </div>
</div>
