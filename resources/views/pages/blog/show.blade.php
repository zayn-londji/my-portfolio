@extends('layouts.app')

@section('title', $post->meta_title ?: ($post->title.' — Zayn LONDJI'))
@section('meta_description', $post->meta_description ?: $post->excerpt)

@section('content')
    {{-- Reading Progress Bar --}}
    <div x-data="{ progress: 0 }"
         x-init="window.addEventListener('scroll', () => { const h = document.documentElement.scrollHeight - window.innerHeight; progress = h > 0 ? Math.min(100, Math.max(0, (window.scrollY / h) * 100)) : 0; }, { passive: true })"
         class="fixed top-0 inset-x-0 h-[3px] z-[60] pointer-events-none bg-transparent">
        <div class="h-full bg-[#2563eb] transition-[width] duration-75" :style="'width: ' + progress + '%'"></div>
    </div>

    {{-- ========================================================
         1. DARK ROUNDED ARTICLE HERO
        ======================================================== --}}
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1320px] mx-auto rounded-[28px] sm:rounded-[44px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-34 pb-12 sm:pb-16 shadow-2xl">
            <div class="pointer-events-none absolute -top-24 right-0 w-[480px] h-[480px] rounded-full bg-[#2563eb]/20 blur-[120px]"></div>

            <div class="relative z-10 max-w-4xl">
                <a href="{{ route('blog.index') }}" class="group inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 border border-white/10 text-xs font-medium text-white/90 transition-colors">
                    <x-icon-arrow direction="left" class="size-3.5" />
                    <span>Retour au blog</span>
                </a>

                <div class="mt-7 flex flex-wrap items-center gap-2.5 text-xs">
                    <span class="px-3.5 py-1 rounded-full bg-[#2563eb] text-white font-semibold">{{ $post->category }}</span>
                    @if ($post->is_premium)
                        <span class="px-3.5 py-1 rounded-full bg-white text-[#0d1118] font-bold">Dossier Premium · {{ $post->formattedPrice() }}</span>
                    @else
                        <span class="px-3.5 py-1 rounded-full bg-white/10 text-white/85 font-medium">Accès libre</span>
                    @endif
                    <span class="text-white/60">{{ $post->reading_time_minutes }} min de lecture · {{ $post->published_at?->format('d M Y') }}</span>
                </div>

                <h1 class="mt-5 text-3xl sm:text-5xl font-semibold tracking-[-0.035em] leading-[1.1] text-white">
                    {{ $post->title }}
                </h1>

                @if ($post->excerpt)
                    <p class="mt-5 text-base sm:text-lg text-white/75 leading-relaxed max-w-3xl">
                        {{ $post->excerpt }}
                    </p>
                @endif

                <div class="mt-8 pt-6 border-t border-white/10 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="size-9 rounded-full bg-[#2563eb] text-white text-xs font-bold flex items-center justify-center">ZL</span>
                        <div>
                            <p class="text-xs font-semibold text-white">Zayn LONDJI</p>
                            <p class="text-[11px] text-white/60">Stratégie · Systèmes · IA &amp; Motion</p>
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
         2. EDITORIAL READING SURFACE + PREMIUM PAYWALL
        ======================================================== --}}
    <article class="py-12 sm:py-16 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]">
        <div class="max-w-[920px] mx-auto">
            <div class="rounded-[30px] sm:rounded-[38px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-4 shadow-sm">
                <div class="rounded-[24px] sm:rounded-[30px] bg-white border border-black/[0.04] p-6 sm:p-12 lg:p-14">
                    @if ($hasAccess)
                        <div class="article-prose">
                            {!! $post->renderedHtml() !!}
                        </div>
                    @else
                        {{-- Free Preview + Dark Editorial Paywall --}}
                        <div class="article-prose relative">
                            {!! $post->previewHtml() !!}
                            <div class="h-28 -mt-20 bg-gradient-to-t from-white via-white/95 to-transparent relative z-10"></div>
                        </div>

                        <div class="mt-2 rounded-[28px] bg-[#0d1118] text-white p-8 sm:p-12 text-center relative overflow-hidden shadow-xl">
                            <div class="pointer-events-none absolute -top-20 left-1/2 -translate-x-1/2 w-80 h-44 rounded-full bg-[#2563eb]/30 blur-[90px]"></div>
                            <div class="relative z-10 max-w-lg mx-auto">
                                <span class="inline-block px-3.5 py-1 rounded-full bg-white/10 text-[#60a5fa] text-[11px] font-semibold uppercase tracking-wider">
                                    Dossier Premium · Contenu réservé
                                </span>
                                <h2 class="mt-4 text-2xl sm:text-3xl font-semibold tracking-tight">
                                    Débloquez l’intégralité de ce dossier ({{ $post->formattedPrice() }}@if($post->price_xaf > 0) · {{ $post->formattedPriceXaf() }}@endif)
                                </h2>
                                <p class="mt-3 text-sm text-white/70 leading-relaxed">
                                    Accédez à l’architecture complète, aux extraits techniques, aux checklists et aux retours d’expérience détaillés.
                                </p>
                                <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                                    <a href="{{ route('contact') }}" class="group inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold transition-colors">
                                        <span>Débloquer cet article</span>
                                        <x-icon-arrow direction="up-right" class="size-3.5" />
                                    </a>
                                    @guest
                                        <a href="{{ route('login') }}" class="px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors">
                                            Déjà membre ? Se connecter
                                        </a>
                                    @else
                                        <a href="{{ route('member.dashboard') }}" class="px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors">
                                            Mon espace membre
                                        </a>
                                    @endguest
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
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
