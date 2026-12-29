<div class="{{ $sheetClasses }}">
    <header class="cv-kora-header">
        <div style="min-width:0; flex:1;">
            <div style="display:inline-flex; align-items:center; gap:6px; padding:2px 9px; border-radius:9999px; background:rgba(255,255,255,0.12); font-size:0.68em; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:#93c5fd; margin-bottom:7px;">
                {{ $ui['profile'] }}
            </div>
            <h1 class="cv-name">{{ $basics['full_name'] ?: 'Votre Nom' }}</h1>
            @if (filled($basics['headline'] ?? ''))
                <div class="cv-headline">{{ $basics['headline'] }}</div>
            @endif
            @if (filled($basics['tagline'] ?? ''))
                <p style="font-size:0.84em; color:rgba(255,255,255,0.74); margin-top:5px;">{{ $basics['tagline'] }}</p>
            @endif
        </div>
        @if ($showPhoto)
            <img src="{{ $photoUrl }}" alt="{{ $basics['full_name'] }}" class="cv-photo cv-photo--{{ $photoShape }}" style="width:76px; height:76px; border:2px solid rgba(255,255,255,0.22);">
        @endif
    </header>

    <div class="cv-kora-grid">
        <aside class="cv-kora-side {{ $isDarkSidebar ? 'cv-is-dark' : '' }}">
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

        <main class="cv-kora-main">
            @foreach ($mainSections as $section)
                @include('cv.partials.section-content', ['section' => $section, 'design' => $design, 'locale' => $locale, 'schema' => $schema])
            @endforeach
        </main>
    </div>
</div>
