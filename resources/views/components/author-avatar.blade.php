@props([
    'size' => 'size-10',
    'border' => 'border border-black/10',
    'site' => null,
    'alt' => null,
])
@php
    $resolvedSite = $site ?? \App\Models\SiteSetting::allKeyed();
    $avatarUrl = \App\Models\SiteSetting::authorAvatarUrl($resolvedSite);
    $objectPos = \App\Models\SiteSetting::authorAvatarObjectClass($resolvedSite);
    $dims = app(\App\Services\SeoService::class)->imageDimensions($avatarUrl);
    $altText = $alt ?: ($resolvedSite['site_name'] ?? 'Zayn LONDJI');
@endphp
<img
    src="{{ $avatarUrl }}"
    alt="{{ $altText }}"
    @if (! empty($dims['width']) && ! empty($dims['height']))
        width="{{ $dims['width'] }}"
        height="{{ $dims['height'] }}"
    @endif
    loading="lazy"
    decoding="async"
    {{ $attributes->merge(['class' => "{$size} rounded-full object-cover {$objectPos} {$border} shrink-0"]) }}
>
