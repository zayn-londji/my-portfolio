{{-- ========================================================
     1. KORA STICKY SCROLL-SCRUBBING HERO + PROBLEM STATEMENT
    ======================================================== --}}
@php
    $site = $site ?? \App\Models\SiteSetting::allKeyed();
    $heroTitleRaw = trim($site['home_hero_title'] ?? 'Attirez des clients. Structurez votre croissance.');
    $heroWords = preg_split('/\s+/u', $heroTitleRaw) ?: ['Attirez', 'des', 'clients.'];
    $problemRaw = trim($site['home_problem_statement'] ?? 'Un site sans visibilité ne vend pas. Des outils dispersés freinent votre croissance.');
    $problemWords = preg_split('/\s+/u', $problemRaw) ?: [];
    $heroSubtitle = $site['home_hero_subtitle'] ?? 'Stratégie digitale, référencement Google (SEO), campagnes publicitaires (Google Ads & Meta Ads), sites web professionnels et outils métier sur mesure : j’accompagne les entreprises qui veulent une présence en ligne rentable et une organisation plus fluide.';
    $heroPrimaryCta = $site['home_hero_primary_cta'] ?? 'Découvrir mes services';
    $heroSecondaryCta = $site['home_hero_secondary_cta'] ?? 'Voir des réalisations';
    $proofLabel = $site['home_proof_label'] ?? 'Entreprises & projets accompagnés';
    $clientLogos = array_values(array_filter(array_map('trim', explode(',', (string) ($site['home_client_logos'] ?? '')))));
    $showHeroCard = filter_var($site['home_show_hero_card'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $activeHeroCase = $heroCase ?? $featuredCase ?? null;
    $heroCardBadge = $activeHeroCase?->hero_badge ?: ($site['home_hero_card_badge'] ?? 'Étude de cas');
    $heroCardHref = $activeHeroCase && isset($featuredCase) && $featuredCase && $activeHeroCase->is($featuredCase)
        ? '#case-study'
        : ($activeHeroCase ? route('case-studies.show', $activeHeroCase) : '#case-study');
@endphp

<section data-kora-hero class="relative h-[250vh] bg-[#f5f5e9]">
    <div class="sticky top-2 sm:top-5 h-[calc(100dvh-1rem)] sm:h-[calc(100vh-2.5rem)] max-w-[1560px] mx-auto px-2 sm:px-5">
        <div class="relative w-full h-full rounded-[26px] sm:rounded-[40px] overflow-hidden shadow-md bg-[#0d1118] border border-white/[0.08] flex flex-col justify-between">
            {{-- Vanta.DOTS backdrop + subtle radial glow for depth on mobile & before WebGL loads --}}
            <div class="absolute inset-0 z-0">
                <div data-vanta-dots aria-hidden="true" class="absolute inset-0 bg-[#0d1118]"></div>
                <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-20 w-[300px] sm:w-[480px] h-[300px] sm:h-[480px] rounded-full bg-[#2563eb]/20 blur-[90px]"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/75 via-[#0d1118]/35 to-[#0d1118]/20 pointer-events-none"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-[#0d1118]/65 via-transparent to-[#0d1118]/25 pointer-events-none"></div>
            </div>

            {{-- Scroll-driven Dark + Blur Veils --}}
            <div data-hero-dark-overlay class="absolute inset-0 z-[1] bg-[#0d1118] opacity-0 pointer-events-none"></div>
            <div data-hero-blur-overlay class="absolute inset-0 z-[2] backdrop-blur-xl bg-black/25 opacity-0 pointer-events-none"></div>

            {{-- PHASE 1: Hero Foreground Content --}}
            <div data-hero-content class="relative z-10 px-5 sm:px-12 lg:px-16 pt-22 sm:pt-28 lg:pt-32 pb-6 sm:pb-10 flex-1 flex flex-col justify-between gap-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <div class="lg:col-span-8">
                        <span class="hero-fade inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/[0.08] border border-white/15 text-[11px] font-medium tracking-[0.02em] text-white/90 mb-4 sm:mb-5" style="animation-delay: 60ms">
                            <span class="size-1.5 rounded-full bg-[#2563eb]"></span>
                            <span>Stratégie digitale · Web · Systèmes</span>
                        </span>

                        <h1 class="text-[clamp(2rem,8.4vw,5.2rem)] font-semibold leading-[1.06] tracking-[-0.035em] text-[#fffffa] text-balance max-w-[740px]">
                            @foreach ($heroWords as $i => $word)
                                <span class="hero-word mr-[0.22em]" style="animation-delay: {{ 80 + ($i * 45) }}ms">{{ $word }}</span>
                            @endforeach
                        </h1>

                        <p class="hero-fade mt-4 sm:mt-6 text-[15px] sm:text-base lg:text-[17px] text-white/80 leading-[1.6] max-w-[560px]" style="animation-delay: 220ms">
                            {{ $heroSubtitle }}
                        </p>

                        <div class="hero-fade mt-6 sm:mt-8 flex flex-col sm:flex-row items-stretch sm:items-center gap-3" style="animation-delay: 300ms">
                            <a href="#services" class="inline-flex items-center justify-center sm:w-auto w-full gap-2.5 px-6 py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-sm font-semibold shadow-lg shadow-[#2563eb]/30 hover:scale-[1.02] active:scale-[0.98] transition-all">
                                <span>{{ $heroPrimaryCta }}</span>
                                <span class="size-1.5 rounded-full bg-white"></span>
                            </a>
                            <a href="#case-study" class="group inline-flex items-center justify-center sm:w-auto w-full gap-2 px-5 py-3.5 rounded-full bg-white/[0.08] hover:bg-white/[0.14] border border-white/15 text-sm font-medium text-white transition-colors">
                                <span>{{ $heroSecondaryCta }}</span>
                                <x-icon-arrow direction="right" class="size-3.5" />
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Bottom Row: Social Proof Left + Kora Exact Floating White Case Study Card Right --}}
                <div class="border-t border-white/[0.08] pt-4 sm:border-0 sm:pt-6 flex flex-col lg:flex-row items-start lg:items-end justify-between gap-4 lg:gap-6">
                    <div class="space-y-3 w-full lg:w-auto">
                        <div class="flex items-center gap-3">
                            <div class="flex -space-x-2 shrink-0">
                                <span class="size-7 rounded-full bg-[#0d1118] ring-2 ring-[#0d1118] border border-white/20 text-[10px] leading-none font-bold text-white flex items-center justify-center">MF</span>
                                <span class="size-7 rounded-full bg-[#2563eb] ring-2 ring-[#0d1118] text-[10px] leading-none font-bold text-white flex items-center justify-center">DG</span>
                                <span class="size-7 rounded-full bg-slate-800 ring-2 ring-[#0d1118] border border-white/20 text-[10px] leading-none font-bold text-white flex items-center justify-center">OG</span>
                                <span class="size-7 rounded-full bg-indigo-700 ring-2 ring-[#0d1118] text-[10px] leading-none font-bold text-white flex items-center justify-center">KT</span>
                            </div>
                            <div class="hidden sm:flex items-center gap-1">
                                @for ($s = 0; $s < 5; $s++)
                                    <span class="size-1.5 rounded-full bg-[#60a5fa]"></span>
                                @endfor
                            </div>
                            <span class="text-xs text-white/90 font-medium leading-snug">{{ $proofLabel }}</span>
                        </div>

                        @if (!empty($clientLogos))
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-x-6 sm:gap-y-1 uppercase font-semibold">
                                @foreach ($clientLogos as $logo)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-white/[0.05] border border-white/[0.08] text-[10px] tracking-[0.12em] text-white/75 sm:bg-transparent sm:border-0 sm:p-0 sm:text-[11px] sm:tracking-[0.18em] sm:text-white/70">{{ $logo }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($showHeroCard && $activeHeroCase)
                        <a href="{{ $heroCardHref }}" class="group w-full sm:w-[400px] rounded-[24px] bg-white/96 backdrop-blur-md text-[#242424] p-3.5 shadow-2xl border border-white/50 hidden md:flex items-center gap-4 hover:-translate-y-1 transition-all duration-300">
                            <div class="size-20 rounded-[16px] overflow-hidden bg-[#0d1118] shrink-0 border border-black/5">
                                @php $heroImgDims = app(\App\Services\SeoService::class)->imageDimensions($activeHeroCase->cover_image ?: 'images/mockups/marius-feudjio.webp'); @endphp
                                <img src="{{ asset($activeHeroCase->cover_image ?: 'images/mockups/marius-feudjio.webp') }}" alt="{{ $activeHeroCase->client_name }}" @if(!empty($heroImgDims['width'])) width="{{ $heroImgDims['width'] }}" height="{{ $heroImgDims['height'] }}" @endif fetchpriority="high" decoding="async" class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500">
                            </div>
                            <div class="min-w-0 flex-1 pr-1">
                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#242424] text-white text-[10px] font-semibold">
                                    {{ $heroCardBadge }}
                                </span>
                                <p class="mt-1.5 text-xs font-semibold text-[#242424] leading-snug line-clamp-2 group-hover:text-[#2563eb] transition-colors">
                                    {{ $activeHeroCase->title }}
                                </p>
                                <div class="mt-2 flex items-center justify-between text-[11px]">
                                    <span class="font-bold text-[#242424]">Étude de cas</span>
                                    <span class="inline-flex items-center gap-1 text-[#616161]">{{ $activeHeroCase->client_name }} <x-icon-arrow direction="up-right" class="size-3" /></span>
                                </div>
                            </div>
                        </a>
                    @endif
                </div>
            </div>

            {{-- PHASE 2: Scroll-Scrubbed Centered Problem Statement --}}
            <div data-problem-wrap class="absolute inset-0 z-20 flex items-center justify-center px-4 sm:px-14 pointer-events-none opacity-0 will-change-transform">
                <p class="text-center text-[clamp(1.85rem,4.2vw,4rem)] font-semibold leading-[1.15] tracking-[-0.03em] text-white max-w-[920px] text-balance">
                    @foreach ($problemWords as $word)
                        <span data-scrub-word class="inline-block mr-[0.24em] opacity-20" style="filter: blur(3.5px)">{{ $word }}</span>
                    @endforeach
                </p>
            </div>
        </div>
    </div>
</section>
