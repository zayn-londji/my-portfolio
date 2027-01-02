@extends('layouts.app')

@section('title', \App\Models\SiteSetting::get('seo_page_courses_title'))
@section('meta_description', \App\Models\SiteSetting::get('seo_page_courses_description'))

@push('json_ld')
    @php $seo = app(\App\Services\SeoService::class); @endphp
    <script type="application/ld+json">{!! json_encode($seo->breadcrumbJsonLd([['name' => 'Accueil', 'url' => $seo->baseUrl().'/'], ['name' => 'Formations', 'url' => route('courses.index')]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @php
        $heroWords = ['Des', 'formations', 'concrètes,', 'issues', 'du', 'terrain.'];
        $courseCovers = ['images/mockups/ogti-safety-center.jpg', 'images/mockups/drilcon-group.webp', 'images/mockups/hellosem.webp'];
        $levels = $courses->pluck('level')->filter()->unique()->values();
    @endphp

    {{-- ========================================================
         1. KORA DARK ROUNDED EDITORIAL HERO
        ======================================================== --}}
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1560px] mx-auto rounded-[28px] sm:rounded-[40px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-36 pb-12 sm:pb-16 shadow-xl">
            <img src="{{ asset('images/editorial/hero-backdrop.webp') }}" alt="Formations Zayn LONDJI" width="1400" height="788" fetchpriority="high" decoding="async" class="absolute inset-0 w-full h-full object-cover object-center opacity-80">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/90 via-[#0d1118]/65 to-[#0d1118]/45 pointer-events-none"></div>

            <div class="relative z-10 max-w-4xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-[11px] sm:text-xs font-medium text-white/90 mb-6 sm:mb-7">
                    <span class="size-2 rounded-full bg-[#2563eb]"></span>
                    <span>Formations &amp; Ressources Vidéo</span>
                </span>

                <h1 class="text-[clamp(2.1rem,5vw,4.8rem)] font-semibold leading-[1.06] tracking-[-0.035em] text-white text-balance">
                    @foreach ($heroWords as $i => $word)
                        <span class="hero-word mr-[0.22em]" style="animation-delay: {{ 100 + ($i * 55) }}ms">{{ $word }}</span>
                    @endforeach
                </h1>

                <p class="hero-word mt-5 sm:mt-6 text-sm sm:text-lg text-white/80 leading-relaxed max-w-2xl" style="animation-delay: 520ms">
                    SEO &amp; Google Business Profile, WordPress, automatisations IA &amp; MCP, production vidéo Motion Design : des programmes courts, denses et directement applicables.
                </p>
            </div>

            <div class="relative z-10 mt-10 sm:mt-14 pt-7 sm:pt-8 border-t border-white/15 grid grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6 text-xs">
                <div>
                    <p class="text-2xl sm:text-3xl font-semibold text-white">100<span class="text-[#60a5fa]">%</span></p>
                    <p class="mt-1 text-white/65">Cas réels &amp; templates fournis</p>
                </div>
                <div>
                    <p class="text-2xl sm:text-3xl font-semibold text-white">HD</p>
                    <p class="mt-1 text-white/65">Vidéos structurées par modules</p>
                </div>
                <div>
                    <p class="text-2xl sm:text-3xl font-semibold text-white">À vie</p>
                    <p class="mt-1 text-white/65">Accès illimité &amp; mises à jour</p>
                </div>
                <div>
                    <p class="text-2xl sm:text-3xl font-semibold text-white">0</p>
                    <p class="mt-1 text-white/65">Blabla théorique inutile</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================
         2. MORPHING FLOATING FILTER + PAGINATION + COURSES CATALOGUE
        ======================================================== --}}
    <section id="courses-grid" class="py-16 sm:py-24 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]"
             x-data="{
                activeLevel: 'all',
                page: 1,
                perPage: 6,
                floating: false,
                courses: {{ Js::from($courses->map(fn ($c) => ['id' => $c->id, 'level' => $c->level])->values()) }},
                get filteredIds() {
                    return this.courses
                        .filter(c => this.activeLevel === 'all' || c.level === this.activeLevel)
                        .map(c => c.id);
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
                selectLevel(lvl) {
                    this.activeLevel = lvl;
                    this.page = 1;
                    if (this.floating) this.scrollToGrid();
                },
                goToPage(p) {
                    this.page = Math.min(Math.max(1, p), this.totalPages);
                    this.scrollToGrid();
                },
                scrollToGrid() {
                    const target = document.getElementById('courses-grid');
                    if (target) {
                        const top = target.getBoundingClientRect().top + window.scrollY - 96;
                        window.scrollTo({ top, behavior: 'smooth' });
                    }
                },
                init() {
                    const anchor = this.$refs.courseFilterAnchor;
                    const grid = this.$el;
                    const update = () => {
                        if (!anchor || !grid) return;
                        const a = anchor.getBoundingClientRect();
                        const g = grid.getBoundingClientRect();
                        this.floating = a.bottom < 86 && g.bottom > 240;
                    };
                    window.addEventListener('scroll', update, { passive: true });
                    window.addEventListener('resize', update, { passive: true });
                    update();
                }
             }">
        <div class="max-w-[1440px] mx-auto">
            {{-- Header + Right-Aligned Filter Block --}}
            <div x-ref="courseFilterAnchor" data-reveal class="mb-12 sm:mb-16 flex flex-col lg:flex-row lg:items-end justify-between gap-8 lg:gap-16">
                <div class="lg:max-w-lg shrink-0">
                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-[#2563eb]">Catalogue</span>
                    <h2 class="mt-3 text-3xl sm:text-5xl font-semibold tracking-[-0.035em] text-[#242424]">
                        Toutes les formations<span class="text-[#2563eb]">.</span>
                    </h2>
                    <p class="mt-3 text-sm sm:text-base text-[#616161]">
                        Filtrez par niveau ou parcours — la barre de filtre vous suit automatiquement au scroll.
                    </p>
                </div>

                <div class="rounded-[26px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-3.5 lg:max-w-[540px]">
                    <div class="flex flex-wrap items-center lg:justify-end gap-2 sm:gap-2.5">
                        <button type="button" @click="selectLevel('all')"
                                :class="activeLevel === 'all' ? 'bg-[#0d1118] text-white shadow-sm' : 'bg-white text-[#525252] hover:text-[#242424] border border-black/[0.05]'"
                                class="min-h-[40px] px-4 sm:px-5 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer">
                            Toutes ({{ $courses->count() }})
                        </button>
                        @foreach ($levels as $lvl)
                            <button type="button" @click="selectLevel('{{ addslashes($lvl) }}')"
                                    :class="activeLevel === '{{ addslashes($lvl) }}' ? 'bg-[#2563eb] text-white shadow-sm' : 'bg-white text-[#525252] hover:text-[#242424] border border-black/[0.05]'"
                                    class="min-h-[40px] px-4 sm:px-5 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer">
                                {{ $lvl }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Floating Morphed Filter Dock on Scroll --}}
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
                        Formations
                    </span>
                    <div class="flex items-center gap-1 overflow-x-auto no-scrollbar">
                        <button type="button" @click="selectLevel('all')"
                                :class="activeLevel === 'all' ? 'bg-white text-[#0d1118]' : 'text-white/75 hover:text-white hover:bg-white/10'"
                                class="min-h-[38px] px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0">
                            Toutes
                        </button>
                        @foreach ($levels as $lvl)
                            <button type="button" @click="selectLevel('{{ addslashes($lvl) }}')"
                                    :class="activeLevel === '{{ addslashes($lvl) }}' ? 'bg-[#2563eb] text-white' : 'text-white/75 hover:text-white hover:bg-white/10'"
                                    class="min-h-[38px] px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0">
                                {{ $lvl }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Courses Grid --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 sm:gap-10">
                @foreach ($courses as $index => $course)
                    <article
                        x-show="isVisible({{ $course->id }})"
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="group rounded-[30px] sm:rounded-[36px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-4 shadow-sm hover:shadow-xl transition-all duration-500 flex flex-col gap-3.5"
                    >
                        <a href="{{ route('courses.show', $course) }}" class="relative rounded-[22px] sm:rounded-[26px] overflow-hidden h-[210px] sm:h-[230px] bg-[#0d1118] block">
                            @php
                                $fallbackCourseCover = $courseCovers[$index % count($courseCovers)];
                                $courseCoverUrl = $course->coverImageUrl() ?: asset($fallbackCourseCover);
                                $courseImgDims = app(\App\Services\SeoService::class)->imageDimensions($course->cover_image ?: $fallbackCourseCover);
                            @endphp
                            <img src="{{ $courseCoverUrl }}" alt="{{ $course->title }}" @if(!empty($courseImgDims['width'])) width="{{ $courseImgDims['width'] }}" height="{{ $courseImgDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full h-full object-cover object-top brightness-[0.8] group-hover:scale-105 transition-transform duration-700">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-black/20"></div>
                            <div class="absolute top-3.5 left-3.5 right-3.5 flex items-center justify-between gap-2">
                                <span class="px-3 py-1 rounded-full bg-black/60 backdrop-blur-md border border-white/15 text-[11px] font-semibold text-white">{{ $course->level }}</span>
                                <span class="px-3 py-1 rounded-full bg-white/92 text-[11px] font-semibold text-[#242424]">{{ $course->duration_label }}</span>
                            </div>
                        </a>

                        <div class="rounded-[22px] sm:rounded-[26px] bg-white border border-black/[0.04] p-6 sm:p-8 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="text-xl sm:text-2xl font-semibold text-[#242424] group-hover:text-[#2563eb] transition-colors leading-snug tracking-[-0.025em]">
                                    <a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a>
                                </h3>
                                <p class="mt-3 text-sm text-[#616161] leading-relaxed">
                                    {{ $course->subtitle }}
                                </p>

                                @if (!empty($course->highlights))
                                    <ul class="mt-6 space-y-2.5 text-xs sm:text-[13px] text-[#404040] pt-5 border-t border-black/[0.06]">
                                        @foreach (array_slice($course->highlights, 0, 3) as $h)
                                            <li class="flex items-start gap-2">
                                                <span class="text-[#2563eb] font-bold">✓</span>
                                                <span>{{ $h }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>

                            <div class="mt-8 pt-5 border-t border-black/[0.06] flex items-center justify-between gap-4">
                                <div>
                                    <p class="text-[10px] uppercase tracking-wider text-[#9c9c9c] font-semibold">Accès complet</p>
                                    <p class="text-2xl font-semibold text-[#242424]">{{ $course->formattedPrice() }}</p>
                                </div>
                                <a href="{{ route('courses.show', $course) }}" class="inline-flex items-center gap-2 min-h-[42px] px-5 py-2.5 rounded-full bg-[#0d1118] group-hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors">
                                    <span>Programme</span>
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

    {{-- ========================================================
         3. PRE-FOOTER TEAM TRAINING CTA
        ======================================================== --}}
    <section class="relative bg-[#f5f5e9] px-3 sm:px-6 lg:px-8 pb-12">
        <div data-reveal class="max-w-[1440px] mx-auto rounded-[28px] sm:rounded-[44px] bg-[#0d1118] text-white px-6 sm:px-14 lg:px-18 py-12 sm:py-18 relative overflow-hidden shadow-2xl">
            <img src="{{ asset('images/editorial/hero-backdrop.webp') }}" alt="Formation sur mesure entreprise" width="1400" height="788" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover object-center opacity-75">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/90 via-[#0d1118]/60 to-[#0d1118]/50 pointer-events-none"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-end justify-between gap-8">
                <div class="max-w-2xl">
                    <span class="inline-block px-3.5 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/20 text-xs font-medium text-white mb-6">
                        Entreprises &amp; Équipes
                    </span>
                    <h2 class="text-2xl sm:text-4xl lg:text-5xl font-semibold tracking-[-0.035em] leading-[1.08]">
                        Besoin de former vos équipes en SEO, WordPress ou automatisations IA ?
                    </h2>
                    <p class="mt-4 text-sm sm:text-base text-white/75">
                        J’interviens également en format atelier privé adapté à vos outils et objectifs internes.
                    </p>
                </div>
                <a href="{{ route('contact') }}" class="group inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-full bg-white hover:bg-[#2563eb] text-[#1c1c1c] hover:text-white text-xs sm:text-sm font-semibold shadow-xl transition-all shrink-0">
                    <span>Demander une formation équipe</span>
                    <x-icon-arrow direction="up-right" class="size-3.5" />
                </a>
            </div>
        </div>
    </section>
@endsection
