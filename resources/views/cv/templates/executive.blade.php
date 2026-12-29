<div class="{{ $sheetClasses }}">
    <header class="cv-exec-header">
        <div style="min-width:0; flex:1;">
            <h1 class="cv-name">{{ $basics['full_name'] ?: 'Votre Nom' }}</h1>
            @if (filled($basics['headline'] ?? ''))
                <div class="cv-headline">{{ $basics['headline'] }}</div>
            @endif
            @if (filled($basics['tagline'] ?? ''))
                <div class="cv-tagline">{{ $basics['tagline'] }}</div>
            @endif
        </div>
        @if ($showPhoto)
            <img src="{{ $photoUrl }}" alt="{{ $basics['full_name'] }}" class="cv-photo cv-photo--{{ $photoShape }}" style="width:74px; height:74px; border:1px solid rgba(13,17,24,0.12);">
        @endif
    </header>

    <div class="cv-exec-contact">
        @include('cv.partials.contact-list', ['basics' => $basics, 'design' => $design, 'schema' => $schema, 'stack' => false])
    </div>

    @php
        $kpis = array_values(array_filter($basics['kpis'] ?? [], fn ($k) => filled($k['value'] ?? '') || filled($k['label'] ?? '')));
    @endphp
    @if (count($kpis) > 0)
        <div class="cv-kpi-strip">
            @foreach ($kpis as $kpi)
                <div class="cv-kpi-box">
                    <div class="cv-kpi-val">{{ $kpi['value'] }}</div>
                    <div class="cv-kpi-lbl">{{ $kpi['label'] }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="cv-body">
        @foreach ($sections as $section)
            @include('cv.partials.section-content', ['section' => $section, 'design' => $design, 'locale' => $locale, 'schema' => $schema])
        @endforeach
    </div>
</div>
