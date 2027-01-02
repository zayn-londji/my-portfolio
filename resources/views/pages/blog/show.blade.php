@extends('layouts.app')

@section('title', $post->resolvedMetaTitle())
@section('meta_description', $post->resolvedMetaDescription())
@section('canonical_url', $post->canonical_url ?: route('blog.show', $post))
@section('og_type', 'article')
@if ($post->ogImageUrl())
    @section('og_image', $post->ogImageUrl())
@endif
@if ($post->cover_image_alt)
    @section('og_image_alt', $post->cover_image_alt)
@endif
@if ($post->robots_noindex)
    @section('meta_robots', 'noindex, nofollow')
@endif

@push('meta_head')
    @php $seoMeta = app(\App\Services\SeoService::class); @endphp
    <meta property="article:author" content="{{ $seoMeta->baseUrl() }}/a-propos">
    @if ($post->published_at)
        <meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
    @endif
    @if ($post->updated_at)
        <meta property="article:modified_time" content="{{ $post->updated_at->toIso8601String() }}">
    @endif
    @if ($post->category)
        <meta property="article:section" content="{{ $post->category }}">
    @endif
    @foreach (collect($post->tags ?? [])->filter() as $tag)
        <meta property="article:tag" content="{{ $tag }}">
    @endforeach
@endpush

@push('json_ld')
    @php $seo = app(\App\Services\SeoService::class); @endphp
    <script type="application/ld+json">{!! json_encode($post->articleJsonLd(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($seo->breadcrumbJsonLd([['name' => 'Accueil', 'url' => $seo->baseUrl().'/'], ['name' => 'Blog', 'url' => route('blog.index')], ['name' => $post->title, 'url' => route('blog.show', $post)]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @if ($faqSchema = $post->faqJsonLd())
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
@endpush

@section('content')
    @php
        $toc = $post->show_toc ? $post->tableOfContents() : [];
        $takeaways = collect($post->key_takeaways ?? [])->filter()->values();
        $faqItems = collect($post->faq_items ?? [])->filter(fn ($f) => filled($f['question'] ?? null) && filled($f['answer'] ?? null))->values();
        $paywallBenefits = collect($post->paywall_benefits ?? [])->filter()->values();
        $coverUrl = $post->coverImageUrl();
        $preview = ! $hasAccess ? $post->previewDetails() : null;
        $site = \App\Models\SiteSetting::allKeyed();
        $authorDisplayName = $post->author?->name ?? ($site['site_name'] ?: 'Zayn LONDJI');
        $authorBio = \App\Models\SiteSetting::authorBio($site);
        $shareUrl = $post->canonical_url ?: route('blog.show', $post);
        $preferredSourceHost = app(\App\Services\SeoService::class)->preferredSourceHost();
    @endphp

    {{-- Reading Progress Bar --}}
    <div x-data="{ progress: 0 }"
         x-init="window.addEventListener('scroll', () => { const h = document.documentElement.scrollHeight - window.innerHeight; progress = h > 0 ? Math.min(100, Math.max(0, (window.scrollY / h) * 100)) : 0; }, { passive: true })"
         class="fixed top-0 inset-x-0 h-[3px] z-[60] pointer-events-none bg-transparent print:hidden">
        <div class="h-full bg-[#2563eb] transition-[width] duration-75" :style="'width: ' + progress + '%'"></div>
    </div>

    <x-blog-floating-share :post="$post" :url="$shareUrl" :preferred-host="$preferredSourceHost" :has-toc="count($toc) >= 2" />

    {{-- ========================================================
         1. DARK ROUNDED ARTICLE HERO
        ======================================================== --}}
    <section class="pt-2.5 sm:pt-5 px-2 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1320px] mx-auto rounded-[26px] sm:rounded-[44px] bg-[#0d1118] text-white overflow-hidden px-4 sm:px-12 lg:px-16 pt-22 sm:pt-34 pb-10 sm:pb-16 shadow-2xl">
            <div class="pointer-events-none absolute -top-24 right-0 w-[480px] h-[480px] rounded-full bg-[#2563eb]/20 blur-[120px]"></div>

            <div class="relative z-10 max-w-4xl">
                <a href="{{ route('blog.index') }}" class="group inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 border border-white/10 text-xs font-medium text-white/90 transition-colors">
                    <x-icon-arrow direction="left" class="size-3.5" />
                    <span>Retour au blog</span>
                </a>

                <div class="mt-7 flex flex-wrap items-center gap-2.5 text-xs">
                    <span class="px-3.5 py-1 rounded-full bg-[#2563eb] text-white font-semibold">{{ $post->category }}</span>
                    @if ($post->is_premium)
                        <span class="px-3.5 py-1 rounded-full bg-white text-[#0d1118] font-bold">
                            Dossier Premium · {{ $post->formattedPrice() }}@if($post->price_xaf > 0) · {{ $post->formattedPriceXaf() }}@endif
                        </span>
                    @else
                        <span class="px-3.5 py-1 rounded-full bg-white/10 text-white/85 font-medium">Accès libre</span>
                    @endif
                    <span class="text-white/60">{{ $post->reading_time_minutes }} min de lecture · {{ $post->published_at?->format('d M Y') }}</span>
                </div>

                <h1 class="mt-5 text-3xl sm:text-5xl font-semibold tracking-[-0.035em] leading-[1.1] text-white">
                    {{ $post->title }}
                </h1>

                @if ($post->subtitle)
                    <p class="mt-3 text-lg sm:text-xl text-[#93c5fd] font-medium leading-snug max-w-3xl">
                        {{ $post->subtitle }}
                    </p>
                @endif

                @if ($post->excerpt)
                    <p class="mt-5 text-base sm:text-lg text-white/75 leading-relaxed max-w-3xl">
                        {{ $post->excerpt }}
                    </p>
                @endif
                @php
                    $videoEmbed = $post->videoEmbed();
                @endphp
                @if ($videoEmbed)
                    <div class="mt-8 aspect-video rounded-[22px] overflow-hidden bg-black/40 border border-white/10">
                        @if ($videoEmbed['type'] === 'mp4')
                            <video controls preload="metadata" class="w-full h-full" src="{{ $videoEmbed['url'] }}"></video>
                        @else
                            <iframe
                                src="{{ $videoEmbed['url'] }}"
                                title="Vidéo associée à l’article"
                                class="w-full h-full"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                            ></iframe>
                        @endif
                    </div>
                @endif

                <div class="mt-8 pt-6 border-t border-white/10 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <x-author-avatar size="size-10" border="border border-white/15" :site="$site" :alt="$authorDisplayName" />
                        <div>
                            <p class="text-xs font-semibold text-white">{{ $authorDisplayName }}</p>
                            <p class="text-[11px] text-white/60">{{ $authorBio }}</p>
                        </div>
                    </div>

                    @if (!empty($post->tags))
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($post->tags as $tag)
                                <span class="px-3 py-1 rounded-full bg-white/[0.07] border border-white/10 text-[11px] text-white/75">#{{ $tag }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================
         2. EDITORIAL READING SURFACE (COVER, TAKEAWAYS, TOC, CONTENT, FAQ, CTA)
        ======================================================== --}}
    <article class="py-10 sm:py-16 px-2 sm:px-6 lg:px-8 bg-[#f5f5e9]">
        <div class="max-w-[960px] mx-auto space-y-8">
            {{-- Cover Image & Caption --}}
            @if ($coverUrl)
                <figure class="rounded-[24px] sm:rounded-[36px] bg-[#f7f7ed] border border-black/[0.06] p-2 sm:p-4 shadow-sm">
                    @php $postCoverDims = app(\App\Services\SeoService::class)->imageDimensions($coverUrl); @endphp
                    <img src="{{ $coverUrl }}" alt="{{ $post->cover_image_alt ?: $post->title }}" @if(!empty($postCoverDims['width'])) width="{{ $postCoverDims['width'] }}" height="{{ $postCoverDims['height'] }}" @endif fetchpriority="high" decoding="async" class="w-full max-h-[520px] object-cover rounded-[22px] sm:rounded-[26px]">
                    @if ($post->cover_image_caption)
                        <figcaption class="mt-3 px-3 text-xs text-[#737373] text-center">{{ $post->cover_image_caption }}</figcaption>
                    @endif
                </figure>
            @endif

            <div class="rounded-[24px] sm:rounded-[38px] bg-[#f7f7ed] border border-black/[0.06] p-2 sm:p-4 shadow-sm">
                <div class="rounded-[20px] sm:rounded-[30px] bg-white border border-black/[0.04] p-4 sm:p-12 lg:p-14">
                    {{-- Key Takeaways (« En bref ») --}}
                    @if ($takeaways->isNotEmpty())
                        <div class="mb-9 rounded-[24px] bg-[#f7f7ed] border border-black/[0.06] p-4 sm:p-7">
                            <p class="text-[11px] uppercase tracking-[0.16em] text-[#2563eb] font-bold mb-3.5">En bref · L’essentiel à retenir</p>
                            <ul class="space-y-2.5 text-sm text-[#242424]">
                                @foreach ($takeaways as $point)
                                    <li class="flex items-start gap-2.5">
                                        <span class="size-5 rounded-full bg-[#2563eb]/15 text-[#2563eb] flex items-center justify-center shrink-0 text-[10px] font-bold mt-0.5">✓</span>
                                        <span>{{ is_array($point) ? ($point['point'] ?? '') : $point }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Automatic Clickable Table of Contents (Full or Premium Teaser) --}}
                    @if (count($toc) >= 2)
                        <nav id="article-toc" aria-label="Sommaire de l’article" class="scroll-mt-28 mb-10 rounded-[24px] bg-[#f5f5e9]/70 border border-black/[0.06] p-4 sm:p-6">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3.5">
                                <p class="text-[11px] uppercase tracking-[0.16em] text-[#737373] font-semibold">
                                    @if ($hasAccess)
                                        Sommaire
                                    @else
                                        Au sommaire de ce dossier ({{ count($toc) }} sections)
                                    @endif
                                </p>
                                @if (! $hasAccess && $preview)
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-[10px] font-semibold">
                                        {{ $preview['total_words'] }} mots · {{ $preview['locked_sections'] }} section(s) réservée(s)
                                    </span>
                                @endif
                            </div>
                            <ol class="space-y-2.5 text-sm">
                                @foreach ($toc as $item)
                                    @php
                                        $isFreeItem = $hasAccess || ($preview && in_array($item['id'], $preview['free_heading_ids'], true));
                                    @endphp
                                    <li class="flex items-center justify-between gap-3 {{ $item['level'] === 3 ? 'pl-5 text-xs text-[#616161]' : 'font-medium text-[#242424]' }}">
                                        @if ($isFreeItem)
                                            <a href="#{{ $item['id'] }}" class="hover:text-[#2563eb] transition-colors flex-1 min-w-0">
                                                {{ $item['text'] }}
                                            </a>
                                            @if (! $hasAccess)
                                                <span class="shrink-0 px-2 py-0.5 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-[10px] font-semibold">Aperçu</span>
                                            @endif
                                        @else
                                            <a href="#debloquer-article" class="flex items-center gap-2 text-[#525252] hover:text-[#2563eb] transition-colors flex-1 min-w-0">
                                                <svg class="size-3.5 text-[#737373] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                                                </svg>
                                                <span class="truncate">{{ $item['text'] }}</span>
                                            </a>
                                            <span class="shrink-0 px-2 py-0.5 rounded-full bg-black/[0.06] text-[#525252] text-[10px] font-semibold">Réservé</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </nav>
                    @endif

                    {{-- Article Body or Premium Paywall --}}
                    @if ($hasAccess)
                        <div class="article-prose">
                            {!! $post->renderedHtml() !!}
                        </div>

                        {{-- Integrated FAQ Accordion --}}
                        @if ($faqItems->isNotEmpty())
                            <div class="mt-14 pt-10 border-t border-black/[0.07]" x-data="{ openFaq: 0 }">
                                <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Questions fréquentes</span>
                                <h2 class="mt-2 text-2xl sm:text-3xl font-semibold tracking-[-0.025em] text-[#242424]">
                                    Pour aller plus loin
                                </h2>
                                <div class="mt-6 space-y-3">
                                    @foreach ($faqItems as $idx => $faq)
                                        <div class="rounded-[20px] bg-[#f7f7ed] border border-black/[0.05] overflow-hidden">
                                            <button type="button" @click="openFaq = openFaq === {{ $idx }} ? -1 : {{ $idx }}" class="w-full px-5 sm:px-6 py-4 text-left flex items-center justify-between gap-4 cursor-pointer">
                                                <span class="text-sm sm:text-base font-semibold text-[#242424]">{{ $faq['question'] }}</span>
                                                <span class="size-7 rounded-full bg-white text-[#242424] flex items-center justify-center text-sm font-bold shrink-0" x-text="openFaq === {{ $idx }} ? '−' : '+'"></span>
                                            </button>
                                            <div x-show="openFaq === {{ $idx }}" x-transition class="px-5 sm:px-6 pb-5 text-sm text-[#525252] leading-relaxed">
                                                {{ $faq['answer'] }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Related Course or Custom End-of-Article CTA --}}
                        @if ($post->relatedCourse)
                            <div class="mt-12 rounded-[26px] bg-[#0d1118] text-white p-7 sm:p-9 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                                <div>
                                    <span class="text-[11px] uppercase tracking-[0.16em] text-[#60a5fa] font-semibold">Formation recommandée</span>
                                    <h3 class="mt-2 text-xl sm:text-2xl font-semibold">{{ $post->relatedCourse->title }}</h3>
                                    <p class="mt-1.5 text-xs sm:text-sm text-white/70">{{ $post->relatedCourse->subtitle }}</p>
                                </div>
                                <a href="{{ route('courses.show', $post->relatedCourse) }}" class="group inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold shrink-0 transition-colors">
                                    <span>Découvrir</span>
                                    <x-icon-arrow direction="up-right" class="size-3.5" />
                                </a>
                            </div>
                        @elseif ($post->cta_title)
                            <div class="mt-12 rounded-[26px] bg-[#0d1118] text-white p-7 sm:p-9 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                                <div>
                                    <h3 class="text-xl sm:text-2xl font-semibold">{{ $post->cta_title }}</h3>
                                    @if ($post->cta_description)
                                        <p class="mt-1.5 text-xs sm:text-sm text-white/70">{{ $post->cta_description }}</p>
                                    @endif
                                </div>
                                <a href="{{ $post->cta_button_url ?: route('contact') }}" class="group inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold shrink-0 transition-colors">
                                    <span>{{ $post->cta_button_label ?: 'En discuter' }}</span>
                                    <x-icon-arrow direction="up-right" class="size-3.5" />
                                </a>
                            </div>
                        @endif
                    @else
                        {{-- Free Preview + Dark Editorial Paywall --}}
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-black/[0.06] text-xs">
                            <span class="font-semibold text-[#2563eb]">Extrait gratuit · Introduction (~{{ $preview['preview_percent'] }} % de l’article)</span>
                            <span class="text-[#737373]">{{ $preview['total_words'] }} mots · {{ $post->reading_time_minutes }} min</span>
                        </div>

                        <div class="article-prose relative">
                            {!! $preview['html'] !!}
                            <div class="h-28 -mt-20 bg-gradient-to-t from-white via-white/95 to-transparent relative z-10"></div>
                        </div>

                        <div id="debloquer-article" class="paywall-content scroll-mt-28 mt-2 rounded-[28px] bg-[#0d1118] text-white p-5 sm:p-12 text-center relative overflow-hidden shadow-xl">
                            <div class="pointer-events-none absolute -top-20 left-1/2 -translate-x-1/2 w-80 h-44 rounded-full bg-[#2563eb]/30 blur-[90px]"></div>
                            <div class="relative z-10 max-w-xl mx-auto">
                                <span class="inline-block px-3.5 py-1 rounded-full bg-white/10 text-[#60a5fa] text-[11px] font-semibold uppercase tracking-wider">
                                    Dossier Premium · Contenu réservé
                                </span>
                                <h2 class="mt-4 text-2xl sm:text-3xl font-semibold tracking-tight">
                                    {{ $post->paywall_title ?: 'Débloquez l’intégralité de ce dossier' }} ({{ $post->formattedPrice() }}@if($post->price_xaf > 0) · {{ $post->formattedPriceXaf() }}@endif)
                                </h2>
                                <p class="mt-3 text-sm text-white/70 leading-relaxed">
                                    Vous venez de lire l’introduction. Débloquez la suite pour accéder à la méthode complète, aux cas pratiques et aux repères directement actionnables.
                                </p>

                                {{-- Volume Proof Pills --}}
                                <div class="mt-5 flex flex-wrap items-center justify-center gap-2 text-[11px] font-semibold text-white/85">
                                    @if (count($toc) >= 2)
                                        <span class="px-3 py-1 rounded-full bg-white/[0.08] border border-white/10">{{ count($toc) }} sections détaillées</span>
                                    @endif
                                    <span class="px-3 py-1 rounded-full bg-white/[0.08] border border-white/10">~{{ $preview['total_words'] }} mots</span>
                                    @if ($faqItems->isNotEmpty())
                                        <span class="px-3 py-1 rounded-full bg-white/[0.08] border border-white/10">{{ $faqItems->count() }} Q&amp;R FAQ</span>
                                    @endif
                                    <span class="px-3 py-1 rounded-full bg-white/[0.08] border border-white/10">Accès à vie</span>
                                </div>

                                @php
                                    $effectiveBenefits = $paywallBenefits->isNotEmpty()
                                        ? $paywallBenefits
                                        : collect([
                                            'Architecture & méthode détaillée étape par étape',
                                            'Exemples concrets, repères sécurité & checklists actionnables',
                                            'Accès illimité immédiat (EUR ou Mobile Money XAF)',
                                        ]);
                                @endphp
                                <ul class="mt-6 space-y-2 text-left max-w-md mx-auto text-xs sm:text-sm text-white/85">
                                    @foreach ($effectiveBenefits as $b)
                                        <li class="flex items-start gap-2.5">
                                            <span class="text-[#60a5fa] font-bold">✓</span>
                                            <span>{{ is_array($b) ? ($b['benefit'] ?? '') : $b }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                                    <a href="{{ route('checkout.show', ['type' => 'post', 'slug' => $post->slug]) }}" class="group inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold transition-colors">
                                        <span>Débloquer cet article</span>
                                        <x-icon-arrow direction="up-right" class="size-3.5" />
                                    </a>
                                    @guest
                                        @if (Route::has('login'))
                                            <a href="{{ route('login') }}" class="px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors">
                                                Déjà membre ? Se connecter
                                            </a>
                                        @endif
                                    @else
                                        @if (Route::has('member.dashboard'))
                                            <a href="{{ route('member.dashboard') }}" class="px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors">
                                                Mon espace membre
                                            </a>
                                        @endif
                                    @endguest
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <x-blog-share-card :post="$post" :url="$shareUrl" :preferred-host="$preferredSourceHost" />
        </div>
    </article>

    {{-- ========================================================
         3. RELATED ARTICLES
        ======================================================== --}}
    @if ($relatedPosts->isNotEmpty())
        <section class="py-12 sm:py-16 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]">
            <div class="max-w-[1200px] mx-auto">
                <div class="flex items-end justify-between mb-8">
                    <h2 class="text-2xl sm:text-4xl font-semibold tracking-[-0.03em] text-[#242424]">
                        À lire ensuite<span class="text-[#2563eb]">.</span>
                    </h2>
                    <a href="{{ route('blog.index') }}" class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-[#242424] hover:text-[#2563eb]">
                        <span>Tous les articles</span>
                        <x-icon-arrow direction="right" class="size-3.5" />
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach ($relatedPosts as $rel)
                        <a href="{{ route('blog.show', $rel) }}" class="group rounded-[28px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 hover:shadow-lg transition-all block">
                            <div class="rounded-[22px] bg-white p-6 sm:p-7 flex flex-col justify-between h-full">
                                <div>
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-[#2563eb]">{{ $rel->category }}</span>
                                        <span class="text-[#737373]">{{ $rel->reading_time_minutes }} min</span>
                                    </div>
                                    <h3 class="mt-3 text-lg sm:text-xl font-semibold text-[#242424] group-hover:text-[#2563eb] transition-colors leading-snug">
                                        {{ $rel->title }}
                                    </h3>
                                </div>
                                <div class="mt-5 pt-4 border-t border-black/[0.05] flex items-center justify-between text-xs font-semibold text-[#242424]">
                                    <span>Lire l’article</span>
                                    <x-icon-arrow direction="up-right" class="size-3.5" />
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
