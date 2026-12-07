@extends('layouts.app')

@section('title', 'Blog & Dossiers Premium — Zayn LONDJI')
@section('meta_description', 'Articles libres et dossiers premium sur le SEO, SEA, développement WordPress & Laravel, automatisations IA & MCP et Motion Design.')

@section('content')
    @php
        $heroWords = ['Articles', 'libres', '&', 'dossiers', 'de', 'fond.'];
    @endphp

    {{-- ========================================================
         1. KORA DARK ROUNDED EDITORIAL HERO
        ======================================================== --}}
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1560px] mx-auto rounded-[28px] sm:rounded-[40px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-36 pb-12 sm:pb-16 shadow-xl">
            <img src="{{ asset('images/editorial/hero-backdrop.jpg') }}" alt="Blog Zayn LONDJI" class="absolute inset-0 w-full h-full object-cover object-center opacity-80">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/90 via-[#0d1118]/65 to-[#0d1118]/45 pointer-events-none"></div>

            <div class="relative z-10 max-w-4xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-[11px] sm:text-xs font-medium text-white/90 mb-6 sm:mb-7">
                    <span class="size-2 rounded-full bg-[#2563eb]"></span>
                    <span>Journal · Analyses &amp; Retours terrain</span>
                </span>

                <h1 class="text-[clamp(2.1rem,5vw,4.8rem)] font-semibold leading-[1.06] tracking-[-0.035em] text-white text-balance">
                    @foreach ($heroWords as $i => $word)
                        <span class="hero-word mr-[0.22em]" style="animation-delay: {{ 100 + ($i * 55) }}ms">{{ $word }}</span>
                    @endforeach
                </h1>

                <p class="hero-word mt-5 sm:mt-6 text-sm sm:text-lg text-white/80 leading-relaxed max-w-2xl" style="animation-delay: 520ms">
                    Stratégie digitale, SEO &amp; SEA, architectures WordPress / Laravel, automatisations IA &amp; MCP : uniquement des retours concrets issus de vrais projets.
                </p>
            </div>
        </div>
    </section>

    {{-- ========================================================
         2. LIVEWIRE FILTERABLE BLOG GRID + PAGINATION
        ======================================================== --}}
    <section class="py-16 sm:py-24 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]">
        <div class="max-w-[1440px] mx-auto">
            <livewire:blog-index />
        </div>
    </section>
@endsection
