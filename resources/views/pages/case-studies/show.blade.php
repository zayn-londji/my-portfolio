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
        $coverPath = $caseStudy->cover_image ?: 'images/mockups/marius-feudjio.webp';
        $resolveMediaUrl = static function (string $path): string {
            $value = trim($path);
            if (preg_match('#^https?://#i', $value) === 1) {
                return $value;
            }

            $isRootRelativeImage = str_starts_with($value, '/images/');
            $localPath = $isRootRelativeImage ? ltrim($value, '/') : $value;
            if (str_starts_with($localPath, 'images/') && ! is_file(public_path($localPath))) {
                $webpPath = preg_replace('/\.(?:jpe?g|png)$/i', '.webp', $localPath);
                if (is_string($webpPath) && $webpPath !== $localPath && is_file(public_path($webpPath))) {
                    $localPath = $webpPath;
                }
            }

            if ($isRootRelativeImage || str_starts_with($localPath, 'images/')) {
                return asset($localPath);
            }
            if (str_starts_with($value, '/')) {
                return $value;
            }
            if (str_starts_with($value, 'images/') || str_starts_with($value, 'storage/')) {
                return asset($value);
            }

            return asset('storage/'.ltrim($value, '/'));
        };
        $coverUrl = $resolveMediaUrl($coverPath);
        $galleryItems = collect($caseStudy->gallery ?? [])
            ->filter(fn ($g) => is_array($g) && filled($g['image'] ?? null))
            ->values();
        $keySteps = collect($caseStudy->key_steps ?? [])
            ->filter(fn ($s) => is_array($s) && (filled($s['title'] ?? null) || filled($s['detail'] ?? null)))
            ->values();
        $tools = array_values(array_filter(array_map('strval', (array) ($caseStudy->tools ?? []))));
    @endphp

    <div x-data="{ lightboxSrc: null, lightboxCaption: '' }">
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
                            <button type="button" @click="lightboxSrc = {{ Js::from($coverUrl) }}; lightboxCaption = {{ Js::from($caseStudy->client_name) }}" class="group relative w-full rounded-[28px] overflow-hidden border border-white/15 bg-black/40 shadow-2xl block text-left cursor-zoom-in">
                                @php $csHeroDims = app(\App\Services\SeoService::class)->imageDimensions($coverPath); @endphp
                                <img src="{{ $coverUrl }}" alt="{{ $caseStudy->client_name }}" @if(!empty($csHeroDims['width'])) width="{{ $csHeroDims['width'] }}" height="{{ $csHeroDims['height'] }}" @endif fetchpriority="high" decoding="async" class="w-full h-[320px] sm:h-[380px] object-cover object-top group-hover:scale-[1.03] transition-transform duration-700">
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
             2. VISUAL PROOF GALLERY (OR FALLBACK MOCKUP FRAME)
            ======================================================== --}}
        <section class="pt-14 sm:pt-20 pb-8 px-4 sm:px-6 lg:px-8 bg-[#f5f5e9]">
            <div class="max-w-[1440px] mx-auto">
                @if ($galleryItems->isNotEmpty())
                    <div data-reveal class="mb-6 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Aperçus &amp; Preuves visuelles</span>
                            <h2 class="mt-2 text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#242424]">
                                Captures &amp; réalisations clés
                            </h2>
                        </div>
                        <span class="text-xs text-[#737373]">Cliquez sur un visuel pour l’agrandir</span>
                    </div>

                    <div class="grid grid-cols-1 {{ $galleryItems->count() > 1 ? 'md:grid-cols-2' : '' }} gap-6">
                        @foreach ($galleryItems as $item)
                            @php
                                $itemPath = (string) $item['image'];
                                $itemUrl = $resolveMediaUrl($itemPath);
                                $itemCaption = trim((string) ($item['caption'] ?? ''));
                                $itemAlt = trim((string) ($item['alt'] ?? '')) ?: ($itemCaption !== '' ? $itemCaption : 'Capture — '.$caseStudy->client_name);
                                $itemDims = app(\App\Services\SeoService::class)->imageDimensions($itemPath);
                            @endphp
                            <figure data-reveal class="rounded-[32px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 sm:p-4 shadow-md flex flex-col">
                                <button type="button" @click="lightboxSrc = {{ Js::from($itemUrl) }}; lightboxCaption = {{ Js::from($itemCaption !== '' ? $itemCaption : $caseStudy->client_name) }}" class="group relative rounded-[24px] overflow-hidden bg-[#0d1118] cursor-zoom-in block text-left">
                                    <img src="{{ $itemUrl }}" alt="{{ $itemAlt }}" @if(!empty($itemDims['width'])) width="{{ $itemDims['width'] }}" height="{{ $itemDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full {{ $galleryItems->count() > 1 ? 'h-[280px] sm:h-[340px]' : 'max-h-[680px]' }} object-cover object-top group-hover:scale-[1.02] transition-transform duration-700">
                                    <div class="absolute bottom-4 right-4 inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-black/65 backdrop-blur-md border border-white/15 text-xs font-semibold text-white group-hover:bg-[#2563eb] transition-colors">
                                        <span>Agrandir</span>
                                        <x-icon-arrow direction="up-right" class="size-3.5" />
                                    </div>
                                </button>
                                @if ($itemCaption !== '')
                                    <figcaption class="px-2 pt-3.5 pb-1 text-xs sm:text-sm text-[#525252] leading-relaxed">
                                        {{ $itemCaption }}
                                    </figcaption>
                                @endif
                            </figure>
                        @endforeach
                    </div>
                @else
                    <div data-reveal class="rounded-[36px] sm:rounded-[44px] bg-[#f7f7ed] border border-black/[0.06] p-4 sm:p-6 shadow-md">
                        <div @click="lightboxSrc = {{ Js::from($coverUrl) }}; lightboxCaption = {{ Js::from($caseStudy->client_name) }}" class="group relative rounded-[28px] overflow-hidden bg-[#0d1118] cursor-zoom-in">
                            <img src="{{ $coverUrl }}" alt="Présentation complète — {{ $caseStudy->client_name }}" @if(!empty($csHeroDims['width'])) width="{{ $csHeroDims['width'] }}" height="{{ $csHeroDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full max-h-[680px] object-cover object-top group-hover:scale-[1.01] transition-transform duration-700">
                            <div class="absolute bottom-5 right-5 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-black/65 backdrop-blur-md border border-white/15 text-xs font-semibold text-white">
                                <span>Voir en plein écran</span>
                                <x-icon-arrow direction="up-right" class="size-3.5" />
                            </div>
                        </div>
                    </div>
                @endif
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
                        <div class="mt-5 article-prose">
                            {!! $caseStudy->challengeHtml() !!}
                        </div>
                    </div>

                    <div data-reveal class="bg-white rounded-[32px] p-8 sm:p-12 border border-black/[0.06] shadow-xs">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2563eb]/10 text-xs font-semibold text-[#2563eb]">02 · Stratégie &amp; Déploiement</span>
                        <h2 class="mt-4 text-2xl sm:text-3xl font-semibold text-[#242424] tracking-[-0.03em]">
                            La solution mise en place
                        </h2>
                        <div class="mt-5 article-prose">
                            {!! $caseStudy->solutionHtml() !!}
                        </div>

                        @if ($keySteps->isNotEmpty())
                            <div class="mt-8 pt-8 border-t border-black/[0.06] grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach ($keySteps as $index => $step)
                                    <div class="rounded-[22px] bg-[#f7f7ed] border border-black/[0.06] p-5 sm:p-6">
                                        <span class="inline-flex items-center justify-center rounded-full bg-[#2563eb] text-white text-[11px] font-bold px-2.5 py-0.5">
                                            {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                                        </span>
                                        @if (filled($step['title'] ?? null))
                                            <h3 class="mt-3 text-base font-semibold text-[#242424] leading-snug">
                                                {{ $step['title'] }}
                                            </h3>
                                        @endif
                                        @if (filled($step['detail'] ?? null))
                                            <p class="mt-2 text-sm text-[#525252] leading-relaxed">
                                                {{ $step['detail'] }}
                                            </p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if (filled($caseStudy->results))
                        <div data-reveal class="bg-white rounded-[32px] p-8 sm:p-12 border border-black/[0.06] shadow-xs">
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#f5f5e9] text-xs font-semibold text-[#2563eb]">03 · Résultats &amp; Impact</span>
                            <h2 class="mt-4 text-2xl sm:text-3xl font-semibold text-[#242424] tracking-[-0.03em]">
                                Ce que le dispositif a changé
                            </h2>
                            <div class="mt-5 article-prose">
                                {!! $caseStudy->resultsHtml() !!}
                            </div>
                        </div>
                    @endif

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
                                        @php
                                            $quoteAvatarUrl = $resolveMediaUrl($clientQuote['image']);
                                            $quoteAvatarDims = app(\App\Services\SeoService::class)->imageDimensions($quoteAvatarUrl);
                                        @endphp
                                    <img src="{{ $quoteAvatarUrl }}" alt="Portrait de {{ $clientQuote['author'] }}" @if(!empty($quoteAvatarDims['width'])) width="{{ $quoteAvatarDims['width'] }}" height="{{ $quoteAvatarDims['height'] }}" @endif loading="lazy" decoding="async" class="size-10 rounded-full object-cover object-top border border-white/20">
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
                                <span class="font-semibold text-[#242424] text-right">{{ $caseStudy->timeline }}</span>
                            </div>
                            @if (filled($caseStudy->role))
                                <div class="flex items-center justify-between gap-4 pb-3 border-b border-black/[0.05]">
                                    <span class="text-[#737373] shrink-0">Rôle</span>
                                    <span class="font-semibold text-[#242424] text-right">{{ $caseStudy->role }}</span>
                                </div>
                            @endif
                            @if (filled($caseStudy->location))
                                <div class="flex items-center justify-between gap-4 pb-3 border-b border-black/[0.05]">
                                    <span class="text-[#737373] shrink-0">Zone</span>
                                    <span class="font-semibold text-[#242424] text-right">{{ $caseStudy->location }}</span>
                                </div>
                            @endif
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

                    @if (!empty($tools))
                        <div class="bg-white rounded-[30px] p-7 sm:p-8 border border-black/[0.06] shadow-xs">
                            <h3 class="text-xs font-semibold uppercase tracking-[0.16em] text-[#737373]">Stack &amp; Outils</h3>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($tools as $tool)
                                    <span class="rounded-full bg-[#f5f5e9] border border-black/[0.06] px-3 py-1.5 text-xs font-medium text-[#242424]">
                                        {{ $tool }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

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

        {{-- Fullscreen Interactive Mockup & Gallery Lightbox --}}
        <div x-show="lightboxSrc !== null" x-cloak x-transition.opacity @keydown.escape.window="lightboxSrc = null; lightboxCaption = ''"
             class="fixed inset-0 z-[100] bg-black/90 backdrop-blur-md flex flex-col items-center justify-center p-4 sm:p-8 gap-4" @click.self="lightboxSrc = null; lightboxCaption = ''">
            <button type="button" @click="lightboxSrc = null; lightboxCaption = ''" class="fixed top-6 right-6 size-11 rounded-full bg-white/15 hover:bg-white text-white hover:text-[#0d1118] flex items-center justify-center text-lg font-bold transition-colors cursor-pointer" aria-label="Fermer">
                ✕
            </button>
            <img :src="lightboxSrc" :alt="lightboxCaption || {{ Js::from($caseStudy->client_name) }}" class="max-h-[84vh] max-w-[94vw] rounded-2xl shadow-2xl object-contain">
            <p x-show="lightboxCaption" x-text="lightboxCaption" class="text-xs sm:text-sm text-white/80 text-center max-w-2xl"></p>
        </div>
    </div>
@endsection
