@extends('layouts.app')

@section('title', $course->resolvedMetaTitle())
@section('meta_description', $course->resolvedMetaDescription())
@section('canonical_url', $course->canonical_url ?: route('courses.show', $course))
@if ($course->ogImageUrl())
    @section('og_image', $course->ogImageUrl())
@endif
@if ($course->robots_noindex)
    @section('meta_robots', 'noindex, nofollow')
@endif

@push('json_ld')
    @php $seo = app(\App\Services\SeoService::class); @endphp
    <script type="application/ld+json">{!! json_encode($course->jsonLd(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($seo->breadcrumbJsonLd([['name' => 'Accueil', 'url' => $seo->baseUrl().'/'], ['name' => 'Formations', 'url' => route('courses.index')], ['name' => $course->title, 'url' => route('courses.show', $course)]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    {{-- ========================================================
         1. DARK EDITORIAL COURSE HERO
        ======================================================== --}}
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1560px] mx-auto rounded-[28px] sm:rounded-[44px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-34 pb-12 sm:pb-16 shadow-2xl">
            <div class="pointer-events-none absolute -top-24 right-0 w-[520px] h-[520px] rounded-full bg-[#2563eb]/20 blur-[130px]"></div>

            <div class="relative z-10 max-w-4xl">
                <a href="{{ route('courses.index') }}" class="group inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 border border-white/10 text-xs font-medium text-white/90 transition-colors">
                    <x-icon-arrow direction="left" class="size-3.5" />
                    <span>Toutes les formations</span>
                </a>

                <div class="mt-7 flex flex-wrap items-center gap-2.5 text-xs">
                    <span class="px-3.5 py-1 rounded-full bg-[#2563eb] text-white font-semibold">{{ $course->level }}</span>
                    <span class="px-3.5 py-1 rounded-full bg-white/10 text-white/85">{{ $course->duration_label }}</span>
                    <span class="px-3.5 py-1 rounded-full bg-white/10 text-white/85">Accès à vie</span>
                </div>

                <h1 class="mt-5 text-3xl sm:text-5xl lg:text-[3.6rem] font-semibold tracking-[-0.035em] leading-[1.08] text-white">
                    {{ $course->title }}
                </h1>

                <p class="mt-5 text-base sm:text-lg text-white/75 leading-relaxed max-w-3xl">
                    {{ $course->description }}
                </p>
            </div>
        </div>
    </section>

    {{-- ========================================================
         2. INTERACTIVE CURRICULUM ACCORDION + STICKY ENROLLMENT CARD
        ======================================================== --}}
    <section class="py-14 sm:py-22 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]" x-data="{ openModule: 0 }">
        <div class="max-w-[1440px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Left Curriculum & Highlights (8 cols) --}}
            <div class="lg:col-span-8 space-y-8">
                <div data-reveal class="rounded-[30px] sm:rounded-[36px] bg-[#f7f7ed] border border-black/[0.06] p-4 sm:p-6">
                    <div class="bg-white rounded-[24px] sm:rounded-[28px] p-6 sm:p-10 border border-black/[0.04]">
                        <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Programme détaillé</span>
                        <h2 class="mt-2 text-2xl sm:text-3xl font-semibold text-[#242424] tracking-[-0.03em]">
                            Ce que vous allez maîtriser module par module
                        </h2>

                        <div class="mt-7 space-y-3">
                            @foreach ($course->modules ?? [] as $mIndex => $module)
                                <div class="rounded-[22px] bg-[#f7f7ed] border border-black/[0.05] overflow-hidden">
                                    <button type="button" @click="openModule = openModule === {{ $mIndex }} ? -1 : {{ $mIndex }}"
                                            class="w-full px-5 sm:px-6 py-5 text-left flex items-center justify-between gap-4 cursor-pointer">
                                        <span class="text-sm sm:text-base font-semibold text-[#242424]">{{ $module['title'] }}</span>
                                        <span class="size-7 rounded-full bg-white border border-black/[0.06] text-[#242424] flex items-center justify-center text-sm font-bold shrink-0"
                                              x-text="openModule === {{ $mIndex }} ? '−' : '+'"></span>
                                    </button>

                                    <div x-show="openModule === {{ $mIndex }}" x-transition class="px-5 sm:px-6 pb-5">
                                        <ul class="space-y-2.5 pt-2 border-t border-black/[0.06]">
                                            @foreach ($module['lessons'] ?? [] as $lesson)
                                                <li class="flex items-center justify-between gap-3 text-xs sm:text-sm text-[#404040] py-1">
                                                    <span class="flex items-center gap-2.5">
                                                        <span class="size-2 rounded-full bg-[#2563eb] shrink-0"></span>
                                                        <span>{{ $lesson }}</span>
                                                    </span>
                                                    @if (str_contains(strtolower($lesson), 'aperçu'))
                                                        <span class="px-2.5 py-0.5 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-[10px] font-semibold shrink-0">Aperçu</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                @php
                    $approvedReviews = $course->reviews()->where('is_approved', true)->with('user')->latest()->take(6)->get();
                @endphp
                @if ($approvedReviews->isNotEmpty())
                    <div class="rounded-[30px] sm:rounded-[36px] bg-[#f7f7ed] border border-black/[0.06] p-4 sm:p-6">
                        <div class="bg-white rounded-[24px] sm:rounded-[28px] p-6 sm:p-10 border border-black/[0.04]">
                            <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Retours d’expérience</span>
                            <h2 class="mt-2 text-2xl font-semibold text-[#242424] tracking-[-0.03em]">
                                Avis des membres ({{ $approvedReviews->count() }})
                            </h2>

                            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach ($approvedReviews as $review)
                                    <div class="rounded-2xl bg-[#f7f7ed] border border-black/[0.05] p-5">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-sm font-semibold text-[#0d1118]">{{ $review->user?->name ?? 'Membre' }}</p>
                                            <span class="text-amber-500 text-xs">{{ str_repeat('★', $review->rating) }}</span>
                                        </div>
                                        <p class="mt-2.5 text-xs sm:text-sm text-[#404040] leading-relaxed">{{ $review->comment }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right Sticky Enrollment Card (4 cols) --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-28">
                <div class="rounded-[32px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 shadow-lg">
                    <div class="rounded-[26px] bg-white border border-black/[0.04] p-7 sm:p-8">
                        <p class="text-[11px] uppercase tracking-[0.16em] text-[#737373] font-semibold">
                            {{ $course->isFree() ? 'Formation offerte' : 'Accès complet' }}
                        </p>
                        <p class="mt-2 text-4xl sm:text-5xl font-semibold text-[#242424] tracking-tight">{{ $course->formattedPrice() }}</p>
                        @if (! $course->isFree() && $course->price_xaf > 0)
                            <p class="mt-1 text-sm font-semibold text-[#2563eb]">ou {{ $course->formattedPriceXaf() }}</p>
                        @endif
                        <p class="mt-1.5 text-xs text-[#616161]">
                            {{ $course->isFree() ? '100 % gratuit · Accès immédiat dans votre espace membre' : 'Paiement unique · Accès à vie & mises à jour' }}
                        </p>

                        @if (!empty($course->highlights))
                            <ul class="mt-6 space-y-3 text-xs sm:text-sm text-[#374151] pt-6 border-t border-black/[0.06]">
                                @foreach ($course->highlights as $h)
                                    <li class="flex items-start gap-2.5">
                                        <span class="size-5 rounded-full bg-[#2563eb]/10 text-[#2563eb] flex items-center justify-center shrink-0 text-[10px] font-bold mt-0.5">✓</span>
                                        <span>{{ $h }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($hasAccess)
                            <a href="{{ route('member.courses.learn', $course) }}" class="group mt-7 inline-flex items-center justify-center gap-2 w-full py-4 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-sm font-semibold transition-colors">
                                <span>Accéder à la formation</span>
                                <x-icon-arrow direction="up-right" class="size-3.5" />
                            </a>
                        @elseif ($course->isFree())
                            @auth
                                <form method="POST" action="{{ route('member.courses.enroll-free', $course) }}" class="mt-7">
                                    @csrf
                                    <button type="submit" class="group inline-flex items-center justify-center gap-2 w-full py-4 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors cursor-pointer">
                                        <span>Rejoindre gratuitement</span>
                                        <x-icon-arrow direction="up-right" class="size-3.5" />
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('register') }}" class="group mt-7 inline-flex items-center justify-center gap-2 w-full py-4 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                                    <span>Créer un compte &amp; accéder gratuitement</span>
                                    <x-icon-arrow direction="up-right" class="size-3.5" />
                                </a>
                                <p class="mt-3 text-[11px] text-center text-[#737373]">
                                    Déjà membre ? <a href="{{ route('login') }}" class="text-[#2563eb] font-semibold hover:underline">Se connecter</a>
                                </p>
                            @endauth
                        @else
                            <a href="{{ route('checkout.show', ['type' => 'course', 'slug' => $course->slug]) }}" class="group mt-7 inline-flex items-center justify-center gap-2 w-full py-4 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-sm font-semibold transition-colors">
                                <span>Rejoindre la formation</span>
                                <x-icon-arrow direction="up-right" class="size-3.5" />
                            </a>

                            <p class="mt-3.5 text-[11px] text-center text-[#737373]">
                                Paiement sécurisé PayPal Business &amp; Carte bancaire · Accès instantané.
                            </p>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </section>
@endsection
