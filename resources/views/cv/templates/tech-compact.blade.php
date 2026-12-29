<div class="{{ $sheetClasses }}">
    <header class="cv-tech-header">
        <div style="min-width:0; flex:1;">
            <h1 class="cv-name">{{ $basics['full_name'] ?: 'Votre Nom' }}</h1>
            @if (filled($basics['headline'] ?? ''))
                <div class="cv-headline">{{ $basics['headline'] }}</div>
            @endif
        </div>
        <div style="text-align:right; color:rgba(255,255,255,0.88); font-size:0.79em; line-height:1.45; max-width:46%;">
            @if (filled($basics['email'] ?? '')) <div>{{ $basics['email'] }}</div> @endif
            @if (filled($basics['phone'] ?? '')) <div>{{ $basics['phone'] }}</div> @endif
            @if (filled($basics['location'] ?? '')) <div>{{ $basics['location'] }}</div> @endif
        </div>
    </header>

    <div class="cv-tech-grid">
        <aside class="cv-sidebar {{ $isDarkSidebar ? 'cv-is-dark' : '' }}">
            @if ($showPhoto)
                <div style="margin-bottom: var(--cv-section-gap);">
                    <img src="{{ $photoUrl }}" alt="{{ $basics['full_name'] }}" class="cv-photo cv-photo--{{ $photoShape }}" style="width:72px; height:72px; border:1px solid rgba(15,23,42,0.1);">
                </div>
            @endif

            @if (filled($basics['website'] ?? '') || count($basics['links'] ?? []) > 0 || filled($basics['mobility'] ?? ''))
                <div class="cv-section">
                    <h2 class="cv-section-title">{{ $ui['links'] }}</h2>
                    @include('cv.partials.contact-list', ['basics' => array_merge($basics, ['email' => '', 'phone' => '', 'location' => '']), 'design' => $design, 'schema' => $schema, 'stack' => true])
                </div>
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
            @foreach ($mainSections as $section)
                @include('cv.partials.section-content', ['section' => $section, 'design' => $design, 'locale' => $locale, 'schema' => $schema])
            @endforeach
        </main>
    </div>
</div>
