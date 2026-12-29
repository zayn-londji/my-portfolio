@extends('layouts.app')

@section('title', $caseStudy->resolvedMetaTitle())
@section('meta_description', $caseStudy->resolvedMetaDescription())
@section('canonical_url', $caseStudy->canonical_url ?: route('case-studies.show', $caseStudy))
@if ($caseStudy->ogImageUrl())
    @section('og_image', $caseStudy->ogImageUrl())
@endif
@if ($caseStudy->robots_noindex)
    @section('meta_robots', 'noindex, nofollow')
@endif

@push('json_ld')
    @php $seo = app(\App\Services\SeoService::class); @endphp
    <script type="application/ld+json">{!! json_encode($caseStudy->jsonLd(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($seo->breadcrumbJsonLd([['name' => 'Accueil', 'url' => $seo->baseUrl().'/'], ['name' => 'Études de cas', 'url' => route('case-studies.index')], ['name' => $caseStudy->client_name, 'url' => route('case-studies.show', $caseStudy)]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @php
        $clientQuote = filled($caseStudy->quote_text) ? [
            'text' => $caseStudy->quote_text,
            'author' => $caseStudy->quote_author ?: $caseStudy->client_name,
            'role' => $caseStudy->quote_role ?: $caseStudy->industry,
            'image' => $caseStudy->quote_avatar,
            'initials' => $caseStudy->quoteInitials(),
        ] : null;
    @endphp

    <div x-data="{ lightbox: false }">
        {{-- ========================================================
             1. CINEMATIC DARK SPLIT HERO
            ======================================================== --}}
        <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
            <div class="relative max-w-[1560px] mx-auto rounded-[32px] sm:rounded-[44px] bg-[#0d1118] text-white overflow-hidden px-6 sm:px-12 lg:px-16 pt-28 sm:pt-34 pb-12 sm:pb-16 shadow-2xl">
                <div class="pointer-events-none absolute -top-24 right-0 w-[520px] h-[520px] rounded-full bg-[#2563eb]/20 blur-[130px]"></div>

                <div class="relative z-10">
                    <a href="{{ route('case-studies.index') }}" class="group inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 border border-white/10 text-xs font-medium text-white/90 transition-colors">
                        <x-icon-arrow direction="left" class="size-3.5" />
                        <span>Toutes les études de cas</span>
                    </a>

                    <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                        {{-- Left Copy & Metrics --}}
                        <div class="lg:col-span-7">
                            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                                <span class="px-3.5 py-1 rounded-full bg-[#2563eb] text-white font-semibold">{{ $caseStudy->category }}</span>
                                <span class="px-3 py-1 rounded-full bg-white/10 text-white/80">{{ $caseStudy->client_name }}</span>
                                <span class="text-white/55">{{ $caseStudy->industry }}</span>
                            </div>

                            <h1 class="mt-6 text-3xl sm:text-5xl lg:text-[3.4rem] font-semibold tracking-[-0.035em] leading-[1.08] text-white">
                                {{ $caseStudy->title }}
                            </h1>

                            <p class="mt-5 text-base sm:text-lg text-white/75 leading-relaxed max-w-2xl">
                                {{ $caseStudy->summary }}
                            </p>

                            @if ($caseStudy->website_url)
                                <a href="{{ $caseStudy->website_url }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-white/20">
                                    <span>Visiter le site de {{ $caseStudy->client_name }}</span>
                                    <x-icon-arrow direction="up-right" class="size-3.5" />
                                </a>
                            @endif

                            @if (!empty($caseStudy->metrics))
                                <div class="mt-10 grid grid-cols-1 {{ count($caseStudy->metrics) > 2 ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }} gap-4">
                                    @foreach ($caseStudy->metrics as $metric)
                                        <div class="rounded-[22px] bg-white/[0.06] border border-white/10 p-5">
                                            <p class="text-3xl font-semibold text-white">
                                                {{ $metric['value'] }}<span class="text-[#60a5fa]">{{ $metric['suffix'] ?? '' }}</span>
                                            </p>
                                            @php
                                                $metricQuery = str_contains($metric['label'], '«') ? \Illuminate\Support\Str::between($metric['label'], '«', '»') : null;
                                            @endphp
                                            @if ($metricQuery)
                                                <p class="mt-2 text-xs font-medium text-white/75">Position Google sur</p>
                                                <p class="mt-2 rounded-xl border border-[#60a5fa]/20 bg-[#2563eb]/15 px-3 py-2.5 text-sm font-semibold leading-snug text-white">« {{ $metricQuery }} »</p>
                                            @else
                                                <p class="mt-1.5 text-sm text-white/75 leading-snug">{{ $metric['label'] }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Right Clickable Mockup Preview --}}
                        <div class="lg:col-span-5">
                            <button type="button" @click="lightbox = true" class="group relative w-full rounded-[28px] overflow-hidden border border-white/15 bg-black/40 shadow-2xl block text-left cursor-zoom-in">
                                @php $csHeroDims = app(\App\Services\SeoService::class)->imageDimensions($caseStudy->cover_image ?: 'images/mockups/marius-feudjio.webp'); @endphp
                                <img src="{{ asset($caseStudy->cover_image ?: 'images/mockups/marius-feudjio.webp') }}" alt="{{ $caseStudy->client_name }}" @if(!empty($csHeroDims['width'])) width="{{ $csHeroDims['width'] }}" height="{{ $csHeroDims['height'] }}" @endif fetchpriority="high" decoding="async" class="w-full h-[320px] sm:h-[380px] object-cover object-top group-hover:scale-[1.03] transition-transform duration-700">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent"></div>
                                <div class="absolute bottom-4 right-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white/95 text-[#0d1118] text-xs font-semibold shadow-lg group-hover:bg-[#2563eb] group-hover:text-white transition-colors">
                                <span>Agrandir l’image</span>
                                    <x-icon-arrow direction="up-right" class="size-3.5" />
                                </div>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ========================================================
             2. FULL-WIDTH HIGH-RES MOCKUP PRESENTATION FRAME
            ======================================================== --}}
        <section class="pt-14 sm:pt-20 pb-8 px-4 sm:px-6 lg:px-8 bg-[#f5f5e9]">
            <div class="max-w-[1440px] mx-auto">
                <div data-reveal class="rounded-[36px] sm:rounded-[44px] bg-[#f7f7ed] border border-black/[0.06] p-4 sm:p-6 shadow-md">
                    <div @click="lightbox = true" class="group relative rounded-[28px] overflow-hidden bg-[#0d1118] cursor-zoom-in">
                        <img src="{{ asset($caseStudy->cover_image ?: 'images/mockups/marius-feudjio.webp') }}" alt="Présentation complète — {{ $caseStudy->client_name }}" @if(!empty($csHeroDims['width'])) width="{{ $csHeroDims['width'] }}" height="{{ $csHeroDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full max-h-[680px] object-cover object-top group-hover:scale-[1.01] transition-transform duration-700">
                        <div class="absolute bottom-5 right-5 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-black/65 backdrop-blur-md border border-white/15 text-xs font-semibold text-white">
                            <span>Voir en plein écran</span>
                            <x-icon-arrow direction="up-right" class="size-3.5" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ========================================================
             3. NARRATIVE BENTO (CHALLENGE, SOLUTION, DELIVERABLES)
            ======================================================== --}}
        <section class="py-12 sm:py-20 px-4 sm:px-6 lg:px-8 bg-[#f5f5e9]">
            <div class="max-w-[1440px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
                {{-- Left Narrative Column (8 cols) --}}
                <div class="lg:col-span-8 space-y-6">
                    <div data-reveal class="bg-white rounded-[32px] p-8 sm:p-12 border border-black/[0.06] shadow-xs">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#f5f5e9] text-xs font-semibold text-[#2563eb]">01 · Le Contexte &amp; le Défi</span>
                        <h2 class="mt-4 text-2xl sm:text-3xl font-semibold text-[#242424] tracking-[-0.03em]">
                            Ce qui bloquait ou restait à construire
                        </h2>
                        <p class="mt-4 text-base text-[#525252] leading-[1.8]">
                            {{ $caseStudy->challenge }}
                        </p>
                    </div>

                    <div data-reveal class="bg-white rounded-[32px] p-8 sm:p-12 border border-black/[0.06] shadow-xs">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2563eb]/10 text-xs font-semibold text-[#2563eb]">02 · Stratégie &amp; Déploiement</span>
                        <h2 class="mt-4 text-2xl sm:text-3xl font-semibold text-[#242424] tracking-[-0.03em]">
                            La solution mise en place
                        </h2>
                        <p class="mt-4 text-base text-[#525252] leading-[1.8]">
                            {{ $caseStudy->solution }}
                        </p>
                    </div>

                    @if ($clientQuote)
                        <div data-reveal class="rounded-[34px] bg-[#1c1c1c] text-white p-8 sm:p-12 shadow-xl relative overflow-hidden">
                            <div class="pointer-events-none absolute -top-20 right-0 w-72 h-72 rounded-full bg-[#2563eb]/20 blur-[90px]"></div>
                            <div class="relative z-10">
                                <div class="flex items-center gap-1 mb-5">
                                    @for ($s = 0; $s < 5; $s++)
                                        <span class="size-2 rounded-full bg-[#2563eb]"></span>
                                    @endfor
                                </div>
                                <p class="text-lg sm:text-2xl font-medium leading-relaxed text-white/95">
                                    {{ $clientQuote['text'] }}
                                </p>
                                <div class="mt-7 pt-6 border-t border-white/10 flex items-center gap-3.5">
                                    @if (!empty($clientQuote['image']))
                                        @php $quoteAvatarDims = app(\App\Services\SeoService::class)->imageDimensions($clientQuote['image']); @endphp
                                    <img src="{{ asset($clientQuote['image']) }}" alt="Portrait de {{ $clientQuote['author'] }}" @if(!empty($quoteAvatarDims['width'])) width="{{ $quoteAvatarDims['width'] }}" height="{{ $quoteAvatarDims['height'] }}" @endif loading="lazy" decoding="async" class="size-10 rounded-full object-cover object-top border border-white/20">
                                    @else
                                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-[#2563eb] text-white text-xs font-bold border border-white/20" aria-hidden="true">{{ $clientQuote['initials'] }}</span>
                                    @endif
                                    <div>
                                        <p class="text-sm font-semibold text-white">{{ $clientQuote['author'] }}</p>
                                        <p class="text-xs text-white/60">{{ $clientQuote['role'] }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Right Sticky Metadata & CTA Sidebar (4 cols) --}}
                <aside class="lg:col-span-4 lg:sticky lg:top-28 space-y-6">
                    <div class="bg-white rounded-[30px] p-7 sm:p-8 border border-black/[0.06] shadow-xs">
                        <h3 class="text-xs font-semibold uppercase tracking-[0.16em] text-[#737373]">Fiche projet</h3>
                        <div class="mt-5 space-y-3.5 text-sm">
                            <div class="flex items-center justify-between pb-3 border-b border-black/[0.05]">
                                <span class="text-[#737373]">Client</span>
                                <span class="font-semibold text-[#242424]">{{ $caseStudy->client_name }}</span>
                            </div>
                            <div class="flex items-center justify-between pb-3 border-b border-black/[0.05]">
                                <span class="text-[#737373]">Secteur</span>
                                <span class="font-semibold text-[#242424] text-right">{{ $caseStudy->industry }}</span>
                            </div>
                            <div class="flex items-center justify-between pb-3 border-b border-black/[0.05]">
                                <span class="text-[#737373]">Format</span>
                                <span class="font-semibold text-[#242424]">{{ $caseStudy->timeline }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-[#737373]">Pilier</span>
                                <span class="px-3 py-1 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-xs font-semibold">{{ $caseStudy->category }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-[30px] p-7 sm:p-8 border border-black/[0.06] shadow-xs">
                        <h3 class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Livrables déployés</h3>
                        <ul class="mt-5 space-y-3">
                            @foreach ($caseStudy->deliverables ?? [] as $item)
                                <li class="flex items-start gap-2.5 text-sm text-[#242424]">
                                    <span class="size-5 rounded-full bg-[#2563eb]/10 text-[#2563eb] flex items-center justify-center shrink-0 text-[10px] font-bold mt-0.5">✓</span>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="rounded-[30px] bg-[#0d1118] text-white p-8 shadow-xl">
                        <h3 class="text-xl font-semibold">Un enjeu similaire ?</h3>
                        <p class="mt-2.5 text-xs text-white/70 leading-relaxed">
                            Présentez-moi votre organisation et voyons quel dispositif aura le plus d’impact concret pour vous.
                        </p>
                        <a href="{{ route('contact') }}" class="group mt-6 inline-flex items-center justify-center gap-2 w-full py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold transition-colors">
                            <span>Parler de mon projet</span>
                            <x-icon-arrow direction="up-right" class="size-3.5" />
                        </a>
                    </div>
                </aside>
            </div>
        </section>

        {{-- ========================================================
             4. OTHER CASE STUDIES
            ======================================================== --}}
        @if ($others->isNotEmpty())
            <section class="py-16 sm:py-20 px-4 sm:px-6 lg:px-8 bg-[#f5f5e9]">
                <div class="max-w-[1440px] mx-auto">
                    <div class="flex items-end justify-between mb-8">
                        <h2 class="text-3xl sm:text-4xl font-semibold tracking-[-0.03em] text-[#242424]">
                            Autres études de cas<span class="text-[#2563eb]">.</span>
                        </h2>
                        <a href="{{ route('case-studies.index') }}" class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-[#242424] hover:text-[#2563eb]">
                            <span>Voir tout</span>
                            <x-icon-arrow direction="right" class="size-3.5" />
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach ($others as $other)
                            <a href="{{ route('case-studies.show', $other) }}" class="group rounded-[32px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 flex flex-col gap-3.5 hover:shadow-lg transition-all">
                                <div class="rounded-[24px] overflow-hidden h-[240px] bg-[#0d1118]">
                                    @php $otherDims = app(\App\Services\SeoService::class)->imageDimensions($other->cover_image ?: 'images/mockups/drilcon-group.webp'); @endphp
                                <img src="{{ asset($other->cover_image ?: 'images/mockups/drilcon-group.webp') }}" alt="{{ $other->client_name }}" @if(!empty($otherDims['width'])) width="{{ $otherDims['width'] }}" height="{{ $otherDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-700">
                                </div>
                                <div class="rounded-[24px] bg-white p-6 flex items-center justify-between gap-4">
                                    <div>
                                        <span class="text-[11px] font-semibold text-[#2563eb]">{{ $other->category }} · {{ $other->client_name }}</span>
                                        <h3 class="mt-1 text-lg font-semibold text-[#242424] group-hover:text-[#2563eb] transition-colors leading-snug">
                                            {{ $other->title }}
                                        </h3>
                                    </div>
                                    <span class="size-10 rounded-full bg-[#f5f5e9] group-hover:bg-[#2563eb] group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                        <x-icon-arrow direction="up-right" class="size-4" />
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Fullscreen Interactive Mockup Lightbox --}}
        <div x-show="lightbox" x-cloak x-transition.opacity @keydown.escape.window="lightbox = false"
             class="fixed inset-0 z-[100] bg-black/90 backdrop-blur-md flex items-center justify-center p-4 sm:p-8" @click.self="lightbox = false">
            <button type="button" @click="lightbox = false" class="fixed top-6 right-6 size-11 rounded-full bg-white/15 hover:bg-white text-white hover:text-[#0d1118] flex items-center justify-center text-lg font-bold transition-colors cursor-pointer" aria-label="Fermer">
                ✕
            </button>
            <img src="{{ asset($caseStudy->cover_image ?: 'images/mockups/marius-feudjio.webp') }}" alt="{{ $caseStudy->client_name }}" @if(!empty($csHeroDims['width'])) width="{{ $csHeroDims['width'] }}" height="{{ $csHeroDims['height'] }}" @endif loading="lazy" decoding="async" class="max-h-[90vh] max-w-[94vw] rounded-2xl shadow-2xl object-contain">
        </div>
    </div>
@endsection
