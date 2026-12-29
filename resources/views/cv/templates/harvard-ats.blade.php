<div class="{{ $sheetClasses }}">
    <header class="cv-header">
        <div style="min-width:0; flex:1;">
            <h1 class="cv-name">{{ $basics['full_name'] ?: 'Votre Nom' }}</h1>
            @if (filled($basics['headline'] ?? ''))
                <div class="cv-headline">{{ $basics['headline'] }}</div>
            @endif
            @include('cv.partials.contact-list', ['basics' => $basics, 'design' => $design, 'schema' => $schema, 'stack' => false])
        </div>
        @if ($showPhoto)
            <img src="{{ $photoUrl }}" alt="{{ $basics['full_name'] }}" class="cv-photo cv-photo--{{ $photoShape }}" style="width:68px; height:68px; border:1px solid rgba(17,24,39,0.14);">
        @endif
    </header>

    <div class="cv-body">
        @foreach ($sections as $section)
            @include('cv.partials.section-content', ['section' => $section, 'design' => $design, 'locale' => $locale, 'schema' => $schema])
        @endforeach
    </div>
</div>
