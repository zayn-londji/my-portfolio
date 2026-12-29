@php
    $stack = $stack ?? false;
    $showIcons = (bool) ($design['show_icons'] ?? true);
    $websiteUrl = $schema->safeUrl($basics['website'] ?? '');
@endphp
<div class="cv-contact-list {{ $stack ? 'cv-contact-list--stack' : '' }}">
    @if (filled($basics['email'] ?? ''))
        <a href="mailto:{{ $basics['email'] }}" class="cv-contact-item">
            @if ($showIcons) @include('cv.partials.icons', ['icon' => 'mail']) @endif
            <span>{{ $basics['email'] }}</span>
        </a>
    @endif
    @if (filled($basics['phone'] ?? ''))
        <a href="tel:{{ preg_replace('/\s+/', '', $basics['phone']) }}" class="cv-contact-item">
            @if ($showIcons) @include('cv.partials.icons', ['icon' => 'phone']) @endif
            <span>{{ $basics['phone'] }}</span>
        </a>
    @endif
    @if (filled($basics['location'] ?? ''))
        <span class="cv-contact-item">
            @if ($showIcons) @include('cv.partials.icons', ['icon' => 'location']) @endif
            <span>{{ $basics['location'] }}</span>
        </span>
    @endif
    @if (filled($basics['mobility'] ?? ''))
        <span class="cv-contact-item">
            @if ($showIcons) @include('cv.partials.icons', ['icon' => 'mobility']) @endif
            <span>{{ $basics['mobility'] }}</span>
        </span>
    @endif
    @if ($websiteUrl)
        <a href="{{ $websiteUrl }}" target="_blank" rel="noopener" class="cv-contact-item">
            @if ($showIcons) @include('cv.partials.icons', ['icon' => 'globe']) @endif
            <span>{{ $schema->shortDisplayUrl($basics['website']) }}</span>
        </a>
    @endif
    @foreach ($basics['links'] ?? [] as $link)
        @php $safeLink = $schema->safeUrl($link['url'] ?? ''); @endphp
        @if ($safeLink)
            <a href="{{ $safeLink }}" target="_blank" rel="noopener" class="cv-contact-item">
                @if ($showIcons) @include('cv.partials.icons', ['icon' => $link['platform'] ?? 'link']) @endif
                <span>{{ $link['label'] ?: $schema->shortDisplayUrl($link['url']) }}</span>
            </a>
        @endif
    @endforeach
</div>
