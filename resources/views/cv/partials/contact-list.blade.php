@php
    $stack = $stack ?? false;
    $mode = $mode ?? 'all'; // all | core | social
    $placement = $design['social_links_placement'] ?? 'ribbon';
    $showIcons = (bool) ($design['show_icons'] ?? true);
    $websiteUrl = $schema->safeUrl($basics['website'] ?? '');
    $includeCore = in_array($mode, ['all', 'core'], true);
    $includeSocial = $mode === 'social' || ($mode === 'all' && $placement !== 'sidebar');
    $iconsOnlySocial = ($mode === 'all' && $placement === 'icons-only');
@endphp
<div class="cv-contact-list {{ $stack ? 'cv-contact-list--stack' : '' }}">
    @if ($includeCore)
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
    @endif

    @if ($includeSocial)
        @if ($websiteUrl)
            @if ($iconsOnlySocial)
                <a href="{{ $websiteUrl }}" target="_blank" rel="noopener" class="cv-contact-icon-btn" title="{{ $schema->shortDisplayUrl($basics['website']) }}">
                    @include('cv.partials.icons', ['icon' => 'globe'])
                </a>
            @else
                <a href="{{ $websiteUrl }}" target="_blank" rel="noopener" class="cv-contact-item">
                    @if ($showIcons) @include('cv.partials.icons', ['icon' => 'globe']) @endif
                    <span>{{ $schema->shortDisplayUrl($basics['website']) }}</span>
                </a>
            @endif
        @endif
        @foreach ($basics['links'] ?? [] as $link)
            @php
                $safeLink = $schema->safeUrl($link['url'] ?? '');
                $linkLabel = $link['label'] ?: $schema->shortDisplayUrl($link['url']);
            @endphp
            @if ($safeLink)
                @if ($iconsOnlySocial)
                    <a href="{{ $safeLink }}" target="_blank" rel="noopener" class="cv-contact-icon-btn" title="{{ $linkLabel }}">
                        @include('cv.partials.icons', ['icon' => $link['platform'] ?? 'link'])
                    </a>
                @else
                    <a href="{{ $safeLink }}" target="_blank" rel="noopener" class="cv-contact-item">
                        @if ($showIcons) @include('cv.partials.icons', ['icon' => $link['platform'] ?? 'link']) @endif
                        <span>{{ $linkLabel }}</span>
                    </a>
                @endif
            @endif
        @endforeach
    @endif
</div>
