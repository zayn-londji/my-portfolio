@extends('layouts.app')

@section('title', \App\Models\SiteSetting::get('seo_page_case_studies_title'))
@section('meta_description', \App\Models\SiteSetting::get('seo_page_case_studies_description'))
@section('canonical_url', route('case-studies.index'))

@push('json_ld')
    @php $seo = app(\App\Services\SeoService::class); @endphp
    <script type="application/ld+json">{!! json_encode($seo->breadcrumbJsonLd([['name' => 'Accueil', 'url' => $seo->baseUrl().'/'], ['name' => 'Études de cas', 'url' => route('case-studies.index')]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @php
        $heroWords = ['Des', 'réalisations', 'conçues', 'pour', 'créer', 'un', 'impact', 'concret.'];
        $featured = $caseStudies->firstWhere('is_featured', true) ?? $caseStudies->first();
        $gridCaseStudies = $featured
            ? $caseStudies->reject(fn ($cs) => $cs->id === $featured->id)->values()
            : $caseStudies;
        $gridCategories = $gridCaseStudies->pluck('category')->filter()->unique()->values();
    @endphp

    {{-- ========================================================
         1. KORA DARK ROUNDED EDITORIAL HERO (MOBILE-FIRST)
        ======================================================== --}}
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1560px] mx-auto rounded-[28px] sm:rounded-[40px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-36 pb-10 sm:pb-16 shadow-xl">
            <img src="{{ asset('images/editorial/hero-backdrop.webp') }}" alt="Études de cas Zayn LONDJI" width="1400" height="788" fetchpriority="high" decoding="async" class="absolute inset-0 w-full h-full object-cover object-center opacity-80">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/90 via-[#0d1118]/65 to-[#0d1118]/45 pointer-events-none"></div>

            <div class="relative z-10 max-w-4xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-[11px] sm:text-xs font-medium text-white/90 mb-6 sm:mb-7">
                    <span class="size-2 rounded-full bg-[#2563eb]"></span>
                    <span>Études de cas &amp; Réalisations</span>
                </span>

                <h1 class="text-[clamp(2.1rem,5vw,4.8rem)] font-semibold leading-[1.06] tracking-[-0.035em] text-white text-balance">
                    @foreach ($heroWords as $i => $word)
                        <span class="hero-word mr-[0.22em]" style="animation-delay: {{ 100 + ($i * 55) }}ms">{{ $word }}</span>
                    @endforeach
                </h1>

                <p class="hero-word mt-5 sm:mt-6 text-sm sm:text-lg text-white/80 leading-relaxed max-w-2xl" style="animation-delay: 580ms">
                    Sites web professionnels, référencement Google (SEO), campagnes Google Ads &amp; Meta Ads, plateformes Laravel et ERP métier sur mesure : des projets réels, menés au Cameroun, en Afrique francophone et en Europe.
                </p>
            </div>

            {{-- Bottom Proof Strip --}}
            <div class="relative z-10 mt-10 sm:mt-14 pt-7 sm:pt-8 border-t border-white/15 grid grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
                <div>
                    <p class="text-2xl sm:text-4xl font-semibold text-white">{{ $caseStudies->count() }}</p>
                    <p class="mt-1 text-[11px] sm:text-xs text-white/65">Études de cas publiées</p>
                </div>
                <div>
                    <p class="text-2xl sm:text-4xl font-semibold text-white">SEO <span class="text-[#60a5fa]">&amp; Ads</span></p>
                    <p class="mt-1 text-[11px] sm:text-xs text-white/65">Google Ads, Meta Ads &amp; 1res positions</p>
                </div>
                <div>
                    <p class="text-2xl sm:text-4xl font-semibold text-white">Web <span class="text-[#60a5fa]">&amp; ERP</span></p>
                    <p class="mt-1 text-[11px] sm:text-xs text-white/65">WordPress, Laravel &amp; outils métier</p>
                </div>
                <div>
                    <p class="text-2xl sm:text-4xl font-semibold text-white">Afrique <span class="text-[#60a5fa]">&amp; Europe</span></p>
                    <p class="mt-1 text-[11px] sm:text-xs text-white/65">Missions locales &amp; internationales</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================
         2. FLAGSHIP FEATURED BENTO CASE STUDY
        ======================================================== --}}
    @if ($featured)
        <section class="pt-12 sm:pt-24 pb-6 sm:pb-8 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]">
            <div class="max-w-[1440px] mx-auto">
                <div data-reveal class="flex flex-wrap items-center justify-between gap-2 mb-5 sm:mb-6">
                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-[#2563eb]">Étude de cas à la une</span>
                    <span class="text-xs text-[#737373]">{{ $featured->client_name }} · {{ $featured->industry }}</span>
                </div>

                <div data-reveal class="rounded-[28px] sm:rounded-[44px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-6 lg:p-8 shadow-xl">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">
                        <div class="lg:col-span-6 flex flex-col gap-4 sm:gap-5 justify-between">
                            <div class="bg-white rounded-[24px] sm:rounded-[30px] p-6 sm:p-11 border border-black/[0.05] shadow-xs flex-1 lg:min-h-[380px] flex flex-col justify-between">
                                <div>
                                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-xs font-semibold">
                                        {{ $featured->category }}
                                    </span>
                                    <h2 class="mt-4 sm:mt-5 text-xl sm:text-3xl lg:text-[2.1rem] font-semibold text-[#242424] tracking-[-0.03em] leading-[1.18]">
                                        {{ $featured->title }}
                                    </h2>
                                    <p class="mt-3 sm:mt-4 text-sm text-[#616161] leading-relaxed">
                                        {{ $featured->summary }}
                                    </p>
                                </div>

                                <div class="mt-7 sm:mt-8 space-y-3 pt-5 sm:pt-6 border-t border-black/[0.06] text-xs sm:text-sm">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="px-3 py-1 rounded-full bg-[#f5f5e9] text-[#616161]">Client</span>
                                        <span class="font-semibold text-[#242424]">{{ $featured->client_name }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="px-3 py-1 rounded-full bg-[#f5f5e9] text-[#616161]">Secteur</span>
                                        <span class="font-semibold text-[#242424] text-right">{{ $featured->industry }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="px-3 py-1 rounded-full bg-[#f5f5e9] text-[#616161]">Format</span>
                                        <span class="font-semibold text-[#242424]">{{ $featured->timeline }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 sm:gap-5">
                                @foreach (array_slice($featured->metrics ?? [], 0, 2) as $metric)
                                    <div class="bg-white rounded-[22px] sm:rounded-[26px] p-5 sm:p-7 border border-black/[0.05] shadow-xs">
                                        <div class="flex items-baseline">
                                            <span class="text-3xl sm:text-4xl font-semibold text-[#242424] tracking-tight">{{ $metric['value'] }}</span>
                                            <span class="text-xl sm:text-2xl font-semibold text-[#2563eb] ml-0.5">{{ $metric['suffix'] ?? '' }}</span>
                                        </div>
                                        @php
                                            $metricQuery = str_contains($metric['label'], '«') ? \Illuminate\Support\Str::between($metric['label'], '«', '»') : null;
                                        @endphp
                                        @if ($metricQuery)
                                            <p class="mt-2 text-xs font-medium text-[#525252]">Position Google sur</p>
                                            <p class="mt-2 rounded-xl bg-[#eff4ff] px-3 py-2 text-xs sm:text-sm font-semibold leading-snug text-[#1d4ed8]">« {{ $metricQuery }} »</p>
                                        @else
                                            <p class="mt-2.5 text-xs text-[#525252] leading-relaxed">{{ $metric['label'] }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="lg:col-span-6 flex flex-col gap-4 sm:gap-5">
                            <a href="{{ route('case-studies.show', $featured) }}" class="group rounded-[24px] sm:rounded-[30px] overflow-hidden relative flex-1 min-h-[280px] sm:min-h-[440px] bg-[#0d1118] block">
                                @php $featCaseDims = app(\App\Services\SeoService::class)->imageDimensions($featured->cover_image ?: 'images/mockups/marius-feudjio.webp'); @endphp
                        <img src="{{ asset($featured->cover_image ?: 'images/mockups/marius-feudjio.webp') }}" alt="{{ $featured->client_name }}" @if(!empty($featCaseDims['width'])) width="{{ $featCaseDims['width'] }}" height="{{ $featCaseDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full h-full object-cover object-top group-hover:scale-[1.03] transition-transform duration-700">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-transparent to-transparent pointer-events-none"></div>
                                <div class="absolute bottom-4 left-4 right-4 sm:bottom-5 sm:left-5 sm:right-5 flex items-center justify-between">
                                    <span class="px-3.5 py-1.5 rounded-full bg-black/55 backdrop-blur-md border border-white/15 text-xs font-semibold text-white">
                                        {{ $featured->client_name }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-white text-[#0d1118] text-xs font-semibold group-hover:bg-[#2563eb] group-hover:text-white transition-colors">
                                        <span>Explorer</span>
                                        <x-icon-arrow direction="up-right" class="size-3.5" />
                                    </span>
                                </div>
                            </a>

                            <a href="{{ route('case-studies.show', $featured) }}" class="group inline-flex items-center justify-center gap-2.5 w-full py-4 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-sm font-semibold shadow-lg shadow-[#2563eb]/20 transition-all">
                                <span>Lire l’étude de cas complète</span>
                                <span class="size-1.5 rounded-full bg-white"></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ========================================================
         3. MORPHING FLOATING FILTER + PAGINATION + MOBILE-FIRST GRID
        ======================================================== --}}
    @if ($gridCaseStudies->isNotEmpty())
    <section id="portfolio-grid" class="py-16 sm:py-24 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]"
             x-data="{
                activeCat: '{{ $category ?: 'all' }}',
                page: 1,
                perPage: 6,
                floating: false,
                studies: {{ Js::from($gridCaseStudies->map(fn ($cs) => ['id' => $cs->id, 'category' => $cs->category])->values()) }},
                get filteredIds() {
                    return this.studies
                        .filter(s => this.activeCat === 'all' || s.category === this.activeCat)
                        .map(s => s.id);
                },
                get totalPages() {
                    return Math.max(1, Math.ceil(this.filteredIds.length / this.perPage));
                },
                get visibleIds() {
                    const start = (this.page - 1) * this.perPage;
                    return this.filteredIds.slice(start, start + this.perPage);
                },
                isVisible(id) {
                    return this.visibleIds.includes(id);
                },
                selectCat(cat) {
                    this.activeCat = cat;
                    this.page = 1;
                    if (this.floating) {
                        this.scrollToGrid();
                    }
                },
                goToPage(p) {
                    this.page = Math.min(Math.max(1, p), this.totalPages);
                    this.scrollToGrid();
                },
                scrollToGrid() {
                    const target = document.getElementById('portfolio-grid');
                    if (target) {
                        const top = target.getBoundingClientRect().top + window.scrollY - 96;
                        window.scrollTo({ top, behavior: 'smooth' });
                    }
                },
                init() {
                    const anchor = this.$refs.filterAnchor;
                    const grid = this.$el;
                    const update = () => {
                        if (!anchor || !grid) return;
                        const anchorRect = anchor.getBoundingClientRect();
                        const gridRect = grid.getBoundingClientRect();
                        this.floating = anchorRect.bottom < 86 && gridRect.bottom > 240;
                    };
                    window.addEventListener('scroll', update, { passive: true });
                    window.addEventListener('resize', update, { passive: true });
                    update();
                }
             }">
        <div class="max-w-[1440px] mx-auto">
            {{-- Inline Filter Anchor Header (Title Left + Clean 2-Line Filter Block Right with Generous Gap) --}}
            <div x-ref="filterAnchor" data-reveal class="mb-12 sm:mb-16 flex flex-col lg:flex-row lg:items-end justify-between gap-8 lg:gap-16">
                <div class="lg:max-w-md shrink-0">
                    <h2 class="text-3xl sm:text-5xl font-semibold tracking-[-0.035em] text-[#242424]">
                        Toutes les études de cas<span class="text-[#2563eb]">.</span>
                    </h2>
                    <p class="mt-3 text-sm sm:text-base text-[#616161]">
                        Filtrez par domaine d’intervention — la barre de filtre vous accompagne automatiquement au scroll.
                    </p>
                </div>

                {{-- 2-Row Clean Filter Block Aligned Right --}}
                <div class="rounded-[26px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-3.5 lg:max-w-[580px]">
                    <div class="flex flex-wrap items-center lg:justify-end gap-2 sm:gap-2.5">
                        <button type="button" @click="selectCat('all')"
                                :class="activeCat === 'all' ? 'bg-[#0d1118] text-white shadow-sm' : 'bg-white text-[#525252] hover:text-[#242424] border border-black/[0.05]'"
                                class="min-h-[40px] px-4 sm:px-5 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer">
                            Toutes ({{ $gridCaseStudies->count() }})
                        </button>
                        @foreach ($gridCategories as $cat)
                            <button type="button" @click="selectCat('{{ addslashes($cat) }}')"
                                    :class="activeCat === '{{ addslashes($cat) }}' ? 'bg-[#2563eb] text-white shadow-sm' : 'bg-white text-[#525252] hover:text-[#242424] border border-black/[0.05]'"
                                    class="min-h-[40px] px-4 sm:px-5 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer">
                                {{ $cat }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Floating Morphed Filter Dock (Appears smoothly on scroll — bottom dock on mobile, sleek side-anchored/floating dock on desktop!) --}}
            <div
                x-show="floating"
                x-cloak
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-6 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-6 scale-95"
                class="fixed bottom-4 inset-x-3 sm:inset-x-auto sm:bottom-6 sm:left-1/2 sm:-translate-x-1/2 z-40 pointer-events-auto"
            >
                <div class="rounded-full bg-[#0d1118]/92 backdrop-blur-xl border border-white/15 shadow-[0_16px_48px_rgba(13,17,24,0.35)] p-1.5 flex items-center gap-1.5 max-w-full">
                    <span class="hidden md:inline-flex items-center gap-1.5 pl-3 pr-2 text-[11px] font-semibold text-white/60 shrink-0">
                        <span class="size-2 rounded-full bg-[#2563eb]"></span>
                        Filtrer
                    </span>
                    <div class="flex items-center gap-1 overflow-x-auto no-scrollbar">
                        <button type="button" @click="selectCat('all')"
                                :class="activeCat === 'all' ? 'bg-white text-[#0d1118]' : 'text-white/75 hover:text-white hover:bg-white/10'"
                                class="min-h-[38px] px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0">
                            Toutes
                        </button>
                        @foreach ($gridCategories as $cat)
                            <button type="button" @click="selectCat('{{ addslashes($cat) }}')"
                                    :class="activeCat === '{{ addslashes($cat) }}' ? 'bg-[#2563eb] text-white' : 'text-white/75 hover:text-white hover:bg-white/10'"
                                    class="min-h-[38px] px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0">
                                {{ $cat }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Kora Soft-Framed 2-Column Showcase Cards (Generous Gap) --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 sm:gap-10 lg:gap-12">
                @foreach ($gridCaseStudies as $cs)
                    <article
                        x-show="isVisible({{ $cs->id }})"
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="group rounded-[28px] sm:rounded-[36px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-4 shadow-sm hover:shadow-xl transition-all duration-500 flex flex-col gap-3 sm:gap-3.5"
                    >
                        {{-- Tall Crisp Mockup Preview --}}
                        <a href="{{ route('case-studies.show', $cs) }}" class="relative rounded-[22px] sm:rounded-[26px] overflow-hidden h-[230px] sm:h-[340px] bg-[#0d1118] block">
                            @php $csItemDims = app(\App\Services\SeoService::class)->imageDimensions($cs->cover_image ?: 'images/mockups/drilcon-group.webp'); @endphp
                            <img src="{{ asset($cs->cover_image ?: 'images/mockups/drilcon-group.webp') }}" alt="{{ $cs->client_name }}" @if(!empty($csItemDims['width'])) width="{{ $csItemDims['width'] }}" height="{{ $csItemDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full h-full object-cover object-top group-hover:scale-[1.04] transition-transform duration-700">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/15 pointer-events-none"></div>

                            <div class="absolute top-3.5 left-3.5 right-3.5 sm:top-4 sm:left-4 sm:right-4 flex items-center justify-between gap-2">
                                <span class="px-3 py-1 rounded-full bg-black/60 backdrop-blur-md border border-white/15 text-[11px] font-semibold text-white">
                                    {{ $cs->category }}
                                </span>
                                <span class="px-3 py-1 rounded-full bg-white/92 backdrop-blur-md text-[11px] font-semibold text-[#242424]">
                                    {{ $cs->client_name }}
                                </span>
                            </div>
                        </a>

                        {{-- White Editorial Card Body --}}
                        <div class="rounded-[22px] sm:rounded-[26px] bg-white border border-black/[0.04] p-5 sm:p-8 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-[11px] uppercase tracking-[0.14em] font-semibold text-[#737373] truncate">{{ $cs->industry }}</span>
                                    <span class="px-3 py-1 rounded-full bg-[#f5f5e9] border border-black/[0.05] text-[11px] font-semibold text-[#242424] shrink-0">{{ $cs->timeline }}</span>
                                </div>

                                <h3 class="mt-3 text-lg sm:text-2xl font-semibold text-[#242424] group-hover:text-[#2563eb] transition-colors leading-snug tracking-[-0.025em]">
                                    <a href="{{ route('case-studies.show', $cs) }}">{{ $cs->title }}</a>
                                </h3>

                                <p class="mt-2.5 sm:mt-3 text-sm text-[#616161] leading-relaxed line-clamp-3">
                                    {{ $cs->summary }}
                                </p>
                            </div>

                            <div class="mt-6 sm:mt-7 pt-5 sm:pt-6 border-t border-black/[0.06] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                @if (!empty($cs->metrics))
                                    <div class="flex items-center gap-5 sm:gap-6">
                                        @foreach (array_slice($cs->metrics, 0, 2) as $m)
                                            <div>
                                                <p class="text-lg sm:text-xl font-semibold text-[#242424] leading-none">
                                                    {{ $m['value'] }}<span class="text-[#2563eb]">{{ $m['suffix'] ?? '' }}</span>
                                                </p>
                                                <p class="text-[11px] text-[#737373] mt-1 line-clamp-1 max-w-[140px]">{{ $m['label'] }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <a href="{{ route('case-studies.show', $cs) }}" class="inline-flex items-center justify-center gap-2 min-h-[42px] px-5 py-2.5 rounded-full bg-[#0d1118] group-hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors shrink-0">
                                    <span>Voir l’étude</span>
                                    <x-icon-arrow direction="up-right" class="size-3.5" />
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Kora Pagination Bar --}}
            <div x-show="totalPages > 1" x-cloak class="mt-14 sm:mt-16 flex flex-wrap items-center justify-center gap-2.5">
                <button type="button" @click="goToPage(page - 1)" :disabled="page <= 1"
                        :class="page <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:border-[#2563eb] hover:text-[#2563eb] cursor-pointer'"
                        class="group inline-flex items-center gap-1.5 min-h-[42px] px-5 py-2.5 rounded-full bg-white border border-black/[0.08] text-xs font-semibold text-[#242424] transition-colors">
                    <x-icon-arrow direction="left" class="size-3.5" />
                    <span>Précédent</span>
                </button>

                <template x-for="p in totalPages" :key="p">
                    <button type="button" @click="goToPage(p)"
                            :class="page === p ? 'bg-[#0d1118] text-white border-[#0d1118] shadow-md' : 'bg-white text-[#525252] border-black/[0.08] hover:border-[#2563eb]'"
                            class="size-10 rounded-full border text-xs font-semibold transition-all cursor-pointer" x-text="p"></button>
                </template>

                <button type="button" @click="goToPage(page + 1)" :disabled="page >= totalPages"
                        :class="page >= totalPages ? 'opacity-40 cursor-not-allowed' : 'hover:border-[#2563eb] hover:text-[#2563eb] cursor-pointer'"
                        class="group inline-flex items-center gap-1.5 min-h-[42px] px-5 py-2.5 rounded-full bg-white border border-black/[0.08] text-xs font-semibold text-[#242424] transition-colors">
                    <span>Suivant</span>
                    <x-icon-arrow direction="right" class="size-3.5" />
                </button>
            </div>
        </div>
    </section>
    @endif

    {{-- ========================================================
         4. KORA PRE-FOOTER CTA
        ======================================================== --}}
    <section class="relative bg-[#f5f5e9] px-3 sm:px-6 lg:px-8 pb-12">
        <div data-reveal class="max-w-[1440px] mx-auto rounded-[28px] sm:rounded-[44px] bg-[#0d1118] text-white px-6 sm:px-14 lg:px-18 py-12 sm:py-18 lg:py-22 relative overflow-hidden shadow-2xl min-h-[380px] sm:min-h-[440px] flex flex-col justify-between">
            <img src="{{ asset('images/editorial/hero-backdrop.webp') }}" alt="Votre prochain projet" width="1400" height="788" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover object-center">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/85 via-[#0d1118]/45 to-[#0d1118]/50 pointer-events-none"></div>

            <div class="relative z-10">
                <span class="inline-block px-3.5 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/20 text-xs font-medium text-white">
                    Votre projet ici demain
                </span>
            </div>

            <div class="relative z-10 mt-10 flex flex-col lg:flex-row lg:items-end justify-between gap-8">
                <div class="max-w-2xl">
                    <h2 class="text-2xl sm:text-5xl font-semibold tracking-[-0.035em] leading-[1.08] text-white">
                        Prêt à structurer un écosystème digital à la hauteur de vos ambitions ?
                    </h2>
                    <div class="mt-7 sm:mt-8">
                        <a href="{{ route('contact') }}" class="group inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full bg-white hover:bg-[#2563eb] text-[#1c1c1c] hover:text-white text-xs sm:text-sm font-semibold shadow-xl transition-all">
                            <span>Discuter de votre projet</span>
                            <x-icon-arrow direction="up-right" class="size-3.5" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
