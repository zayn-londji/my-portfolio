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

    <div class="cv-tr-ribbon">
        @include('cv.partials.contact-list', ['basics' => $basics, 'design' => $design, 'schema' => $schema, 'stack' => false])
    </div>

    <div class="cv-tr-body">
        <aside class="cv-sidebar {{ $isDarkSidebar ? 'cv-is-dark' : '' }}">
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
