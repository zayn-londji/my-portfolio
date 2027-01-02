@extends('layouts.app')

@section('title', \App\Models\SiteSetting::get('seo_page_blog_title'))
@section('meta_description', \App\Models\SiteSetting::get('seo_page_blog_description'))

@push('json_ld')
    @php $seo = app(\App\Services\SeoService::class); @endphp
    <script type="application/ld+json">{!! json_encode($seo->breadcrumbJsonLd([['name' => 'Accueil', 'url' => $seo->baseUrl().'/'], ['name' => 'Blog', 'url' => route('blog.index')]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @php
        $heroWords = ['Articles', 'libres', '&', 'dossiers', 'de', 'fond.'];
        $preferredSourceHost = app(\App\Services\SeoService::class)->preferredSourceHost();
    @endphp

    {{-- ========================================================
         1. KORA DARK ROUNDED EDITORIAL HERO
        ======================================================== --}}
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1560px] mx-auto rounded-[28px] sm:rounded-[40px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-36 pb-12 sm:pb-16 shadow-xl">
            <img src="{{ asset('images/editorial/hero-backdrop.webp') }}" alt="Blog Zayn LONDJI" width="1400" height="788" fetchpriority="high" decoding="async" class="absolute inset-0 w-full h-full object-cover object-center opacity-80">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/90 via-[#0d1118]/65 to-[#0d1118]/45 pointer-events-none"></div>

            <div class="relative z-10 max-w-4xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-[11px] sm:text-xs font-medium text-white/90 mb-6 sm:mb-7">
                    <span class="size-2 rounded-full bg-[#2563eb]"></span>
                    <span>Journal · Analyses &amp; Retours terrain</span>
                </span>

                <h1 class="text-[clamp(2.1rem,5vw,4.8rem)] font-semibold leading-[1.06] tracking-[-0.035em] text-white text-balance">
                    @foreach ($heroWords as $i => $word)
                        <span class="hero-word mr-[0.22em]" style="animation-delay: {{ 100 + ($i * 55) }}ms">{{ $word }}</span>
                    @endforeach
                </h1>

                <p class="hero-word mt-5 sm:mt-6 text-sm sm:text-lg text-white/80 leading-relaxed max-w-2xl" style="animation-delay: 520ms">
                    Stratégie digitale, SEO &amp; SEA, architectures WordPress / Laravel, automatisations IA &amp; MCP : uniquement des retours concrets issus de vrais projets.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-2.5">
                    <a href="https://www.google.com/preferences/source?q={{ rawurlencode($preferredSourceHost) }}" target="_blank" rel="noopener noreferrer" class="group min-h-[42px] inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold transition-colors shadow-lg">
                        <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.25l2.92 5.91 6.53.95-4.72 4.6 1.11 6.5L12 17.14l-5.84 3.07 1.11-6.5-4.72-4.6 6.53-.95L12 2.25z"/></svg>
                        <span>Ajouter à vos sources préférées Google</span>
                        <x-icon-arrow direction="up-right" class="size-3.5" />
                    </a>
                    <a href="{{ route('seo.rss') }}" target="_blank" rel="noopener noreferrer" class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white/10 hover:bg-white/20 backdrop-blur-md border border-white/15 text-white text-xs font-semibold transition-colors">
                        <svg class="size-3.5 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/></svg>
                        <span>Flux RSS</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================
         2. LIVEWIRE FILTERABLE BLOG GRID + PAGINATION
        ======================================================== --}}
    <section class="py-16 sm:py-24 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]">
        <div class="max-w-[1440px] mx-auto">
            <livewire:blog-index />
        </div>
    </section>
@endsection
