@extends('layouts.app')

@section('title', \App\Models\SiteSetting::get('seo_page_contact_title'))
@section('meta_description', \App\Models\SiteSetting::get('seo_page_contact_description'))

@push('json_ld')
    @php $seo = app(\App\Services\SeoService::class); @endphp
    <script type="application/ld+json">{!! json_encode($seo->breadcrumbJsonLd([['name' => 'Accueil', 'url' => $seo->baseUrl().'/'], ['name' => 'Contact', 'url' => route('contact')]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @php
        $heroWords = ['Parlons', 'de', 'votre', 'prochain', 'projet.'];
    @endphp

    {{-- ========================================================
         1. KORA DARK ROUNDED EDITORIAL HERO
        ======================================================== --}}
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1560px] mx-auto rounded-[28px] sm:rounded-[40px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-36 pb-12 sm:pb-16 shadow-xl">
            <img src="{{ asset('images/editorial/hero-backdrop.webp') }}" alt="Contact Zayn LONDJI" width="1400" height="788" fetchpriority="high" decoding="async" class="absolute inset-0 w-full h-full object-cover object-center opacity-80">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/92 via-[#0d1118]/68 to-[#0d1118]/45 pointer-events-none"></div>

            <div class="relative z-10 max-w-4xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-[11px] sm:text-xs font-medium text-white/90 mb-6 sm:mb-7">
                    <span class="size-2 rounded-full bg-[#2563eb]"></span>
                    <span>Premier échange découverte gratuit · 30 min</span>
                </span>

                <h1 class="text-[clamp(2.1rem,5vw,4.8rem)] font-semibold leading-[1.06] tracking-[-0.035em] text-white text-balance">
                    @foreach ($heroWords as $i => $word)
                        <span class="hero-word mr-[0.22em]" style="animation-delay: {{ 100 + ($i * 55) }}ms">{{ $word }}</span>
                    @endforeach
                </h1>

                <p class="hero-word mt-5 sm:mt-6 text-sm sm:text-lg text-white/80 leading-relaxed max-w-2xl" style="animation-delay: 480ms">
                    Décrivez brièvement votre contexte et vos objectifs. Je lis personnellement chaque message et je vous réponds sous 24 à 48h ouvrées.
                </p>
            </div>
        </div>
    </section>

    {{-- ========================================================
         2. KORA SOFT-FRAMED 2-COLUMN CONTACT BENTO
        ======================================================== --}}
    <section class="py-14 sm:py-22 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]" x-data="{ copied: false, copy() { navigator.clipboard?.writeText('hello@zaynlondji.com'); this.copied = true; setTimeout(() => this.copied = false, 2000); } }">
        <div class="max-w-[1440px] mx-auto">
            <div data-reveal class="rounded-[30px] sm:rounded-[42px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-5 shadow-md grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                {{-- Left Dark Info & Process Card (5 cols) --}}
                <div class="lg:col-span-5 rounded-[24px] sm:rounded-[32px] bg-[#1c1c1c] text-white p-7 sm:p-11 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-[0.18em] text-[#60a5fa]">Comment ça se passe</span>
                        <h2 class="mt-4 text-2xl sm:text-3xl font-semibold leading-snug">
                            Un échange direct, clair et sans pression commerciale.
                        </h2>

                        <ol class="mt-8 space-y-5">
                            <li class="flex items-start gap-3.5">
                                <span class="size-7 rounded-full bg-[#2563eb]/20 text-[#60a5fa] text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">01</span>
                                <div>
                                    <p class="text-sm font-semibold text-white">Analyse de votre demande</p>
                                    <p class="text-xs text-white/65 mt-1 leading-relaxed">Je prends connaissance de votre site, votre marché et vos enjeux avant notre appel.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3.5">
                                <span class="size-7 rounded-full bg-[#2563eb]/20 text-[#60a5fa] text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">02</span>
                                <div>
                                    <p class="text-sm font-semibold text-white">Échange découverte (30 min)</p>
                                    <p class="text-xs text-white/65 mt-1 leading-relaxed">On clarifie les priorités, le périmètre réaliste et les leviers les plus rentables.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3.5">
                                <span class="size-7 rounded-full bg-[#2563eb]/20 text-[#60a5fa] text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">03</span>
                                <div>
                                    <p class="text-sm font-semibold text-white">Feuille de route &amp; proposition</p>
                                    <p class="text-xs text-white/65 mt-1 leading-relaxed">Vous recevez un plan d’action structuré, un calendrier et un budget transparent.</p>
                                </div>
                            </li>
                        </ol>
                    </div>

                    <div class="mt-10 pt-7 border-t border-white/10 space-y-4">
                        <p class="text-[11px] uppercase tracking-[0.16em] text-white/45 font-semibold">Contact direct</p>
                        <button type="button" @click="copy()" class="inline-flex items-center gap-3 pl-2 pr-4 py-2 rounded-full bg-white/10 hover:bg-white/15 border border-white/15 text-xs font-semibold text-white transition-colors cursor-pointer">
                            <span class="size-7 rounded-full bg-[#2563eb] text-white flex items-center justify-center text-[11px]">@</span>
                            <span x-text="copied ? 'Email copié !' : 'hello@zaynlondji.com'"></span>
                        </button>
                        <p class="text-xs text-white/55">Disponible pour collaborations locales &amp; internationales.</p>
                    </div>
                </div>

                {{-- Right Livewire Form Card (7 cols) --}}
                <div class="lg:col-span-7 rounded-[24px] sm:rounded-[32px] bg-white border border-black/[0.04] p-6 sm:p-11">
                    <livewire:contact-form />
                </div>
            </div>
        </div>
    </section>
@endsection
