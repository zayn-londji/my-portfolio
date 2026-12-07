{{-- ========================================================
     1. KORA STICKY SCROLL-SCRUBBING HERO + PROBLEM STATEMENT
    ======================================================== --}}
@php
    $heroWords = ['Votre', 'partenaire', 'pour', 'bâtir', 'des', 'systèmes', 'qui', 'durent.'];
    $problemWords = ['Les', 'méthodes', 'qui', 'vous', 'ont', 'aidé', 'à', 'démarrer', 'ne', 'suffiront', 'pas', 'pour', 'changer', 'd’échelle.'];
@endphp

<section data-kora-hero class="relative h-[250vh] bg-[#f5f5e9]">
    <div class="sticky top-3 sm:top-5 h-[calc(100vh-1.5rem)] sm:h-[calc(100vh-2.5rem)] max-w-[1560px] mx-auto px-3 sm:px-5">
        <div class="relative w-full h-full rounded-[32px] sm:rounded-[40px] overflow-hidden shadow-md bg-[#0d1118] flex flex-col justify-between">
            {{-- Ethereal Kora Photographic Backdrop (subtle deep blue/slate editorial glaze) --}}
            <div class="absolute inset-0 z-0">
                <img src="{{ asset('images/editorial/hero-backdrop.jpg') }}" alt="Zayn LONDJI — Direction artistique" class="w-full h-full object-cover object-center select-none scale-[1.02]">
                <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/75 via-[#0d1118]/35 to-[#0d1118]/20"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-[#0d1118]/65 via-transparent to-[#0d1118]/25"></div>
            </div>

            {{-- Scroll-driven Dark + Blur Veils --}}
            <div data-hero-dark-overlay class="absolute inset-0 z-[1] bg-[#0d1118] opacity-0 pointer-events-none"></div>
            <div data-hero-blur-overlay class="absolute inset-0 z-[2] backdrop-blur-xl bg-black/25 opacity-0 pointer-events-none"></div>

            {{-- PHASE 1: Hero Foreground Content --}}
            <div data-hero-content class="relative z-10 px-6 sm:px-12 lg:px-16 pt-24 sm:pt-28 lg:pt-32 pb-7 sm:pb-10 flex-1 flex flex-col justify-between will-change-transform">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <div class="lg:col-span-8">
                        <h1 class="text-[clamp(2.5rem,5vw,5.2rem)] font-semibold leading-[1.05] tracking-[-0.035em] text-[#fffffa] text-balance max-w-[740px]">
                            @foreach ($heroWords as $i => $word)
                                <span class="hero-word mr-[0.22em]" style="animation-delay: {{ 120 + ($i * 65) }}ms">{{ $word }}</span>
                            @endforeach
                        </h1>

                        <p class="hero-word mt-6 text-sm sm:text-base lg:text-[17px] text-white/85 leading-relaxed max-w-[520px]" style="animation-delay: 680ms">
                            Stratégie digitale, acquisition SEO/SEA, outils métier sur mesure, automatisations IA &amp; Motion Design — pilotés avec clarté de A à Z.
                        </p>

                        <div class="hero-word mt-8 flex flex-wrap items-center gap-4" style="animation-delay: 820ms">
                            <a href="#services" class="inline-flex items-center gap-2.5 px-6 py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs sm:text-sm font-semibold shadow-lg shadow-[#2563eb]/30 hover:scale-[1.02] active:scale-[0.98] transition-all">
                                <span>Nos Services</span>
                                <span class="size-1.5 rounded-full bg-white"></span>
                            </a>
                            <a href="#accompagnement" class="group inline-flex items-center gap-1.5 px-4 py-3 text-xs sm:text-sm font-medium text-white/95 hover:text-white transition-colors">
                                <span>Formats &amp; Offres</span>
                                <x-icon-arrow direction="right" class="size-3.5" />
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Bottom Row: Social Proof Left + Kora Exact Floating White Case Study Card Right --}}
                <div class="pt-6 flex flex-col lg:flex-row items-start lg:items-end justify-between gap-6">
                    <div class="space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="flex -space-x-2">
                                <span class="size-7 rounded-full bg-[#0d1118] border-2 border-white/80 text-[10px] font-bold text-white flex items-center justify-center">MF</span>
                                <span class="size-7 rounded-full bg-[#2563eb] border-2 border-white/80 text-[10px] font-bold text-white flex items-center justify-center">DG</span>
                                <span class="size-7 rounded-full bg-slate-800 border-2 border-white/80 text-[10px] font-bold text-white flex items-center justify-center">OG</span>
                                <span class="size-7 rounded-full bg-indigo-700 border-2 border-white/80 text-[10px] font-bold text-white flex items-center justify-center">KT</span>
                            </div>
                            <div class="flex items-center gap-1">
                                @for ($s = 0; $s < 5; $s++)
                                    <span class="size-1.5 rounded-full bg-[#60a5fa]"></span>
                                @endfor
                            </div>
                            <span class="text-xs text-white/90 font-medium">Organisations &amp; dirigeants accompagnés</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-[11px] uppercase tracking-[0.18em] text-white/70 font-semibold">
                            <span>DRILCON GROUP</span>
                            <span>OGTI SAFETY</span>
                            <span>MARIUS FEUDJIO</span>
                            <span>KMERTRADE</span>
                        </div>
                    </div>

                    @if ($featuredCase)
                        <a href="#case-study" class="group w-full sm:w-[400px] rounded-[24px] bg-white/96 backdrop-blur-md text-[#242424] p-3.5 shadow-2xl border border-white/50 flex items-center gap-4 hover:-translate-y-1 transition-all duration-300">
                            <div class="size-20 rounded-[16px] overflow-hidden bg-[#0d1118] shrink-0 border border-black/5">
                                <img src="{{ asset('images/mockups/marius-feudjio.png') }}" alt="{{ $featuredCase->client_name }}" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">
                            </div>
                            <div class="min-w-0 flex-1 pr-1">
                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#242424] text-white text-[10px] font-semibold">
                                    Nouvelle étude de cas
                                </span>
                                <p class="mt-1.5 text-xs font-semibold text-[#242424] leading-snug line-clamp-2 group-hover:text-[#2563eb] transition-colors">
                                    {{ $featuredCase->title }}
                                </p>
                                <div class="mt-2 flex items-center justify-between text-[11px]">
                                    <span class="font-bold text-[#242424]">100% Clé en main</span>
                                    <span class="inline-flex items-center gap-1 text-[#616161]">{{ $featuredCase->client_name }} <x-icon-arrow direction="up-right" class="size-3" /></span>
                                </div>
                            </div>
                        </a>
                    @endif
                </div>
            </div>

            {{-- PHASE 2: Scroll-Scrubbed Centered Problem Statement --}}
            <div data-problem-wrap class="absolute inset-0 z-20 flex items-center justify-center px-6 sm:px-14 pointer-events-none opacity-0 will-change-transform">
                <p class="text-center text-[clamp(1.85rem,4.2vw,4rem)] font-semibold leading-[1.15] tracking-[-0.03em] text-white max-w-[920px] text-balance">
                    @foreach ($problemWords as $word)
                        <span data-scrub-word class="inline-block mr-[0.24em] opacity-20" style="filter: blur(3.5px)">{{ $word }}</span>
                    @endforeach
                </p>
            </div>
        </div>
    </div>
</section>
