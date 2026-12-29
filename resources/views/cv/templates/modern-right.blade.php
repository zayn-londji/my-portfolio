<div class="{{ $sheetClasses }}">
    <main class="cv-main">
        <header style="margin-bottom: var(--cv-section-gap); padding-bottom: 12px; border-bottom: 2px solid var(--cv-primary);">
            <h1 class="cv-name">{{ $basics['full_name'] ?: 'Votre Nom' }}</h1>
            @if (filled($basics['headline'] ?? ''))
                <div class="cv-headline">{{ $basics['headline'] }}</div>
            @endif
            @if (filled($basics['tagline'] ?? ''))
                <p class="cv-item-meta" style="margin-top:5px; font-size:0.86em;">{{ $basics['tagline'] }}</p>
            @endif
        </header>

        @foreach ($mainSections as $section)
            @include('cv.partials.section-content', ['section' => $section, 'design' => $design, 'locale' => $locale, 'schema' => $schema])
        @endforeach
    </main>

    <aside class="cv-sidebar {{ $isDarkSidebar ? 'cv-is-dark' : '' }}">
        @if ($showPhoto)
            <div style="display:flex; justify-content:center; margin-bottom: var(--cv-section-gap);">
                <img src="{{ $photoUrl }}" alt="{{ $basics['full_name'] }}" class="cv-photo cv-photo--{{ $photoShape }}" style="width:92px; height:92px; border:3px solid {{ $isDarkSidebar ? 'rgba(255,255,255,0.22)' : 'rgba(15,23,42,0.08)' }};">
            </div>
        @endif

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
</div>
