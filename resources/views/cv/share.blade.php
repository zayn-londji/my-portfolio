@extends('layouts.app')

@php
    $shareLink = $shareLink ?? null;
    $coverLetter = $coverLetter ?? null;
    $featuredCaseStudies = $featuredCaseStudies ?? collect();
    $canDownload = $allowDownload ?? ($resume->share_allow_download ?? true);
    $displayName = $basics['full_name'] ?: $resume->title;
    $previewPdfUrl = route('cv.share.preview-pdf', ['token' => $token]);
    $welcomeMessage = filled($shareLink?->welcome_note)
        ? $shareLink->welcome_note
        : \App\Models\ResumeShareLink::defaultWelcomeMessage($locale ?? 'fr');
@endphp

@section('title', $displayName.' — CV')
@section('meta_robots', 'noindex, nofollow, noarchive')
@section('meta_description', 'Consultation privée du CV de '.$displayName)

@push('meta_head')
    @vite(['resources/js/cv-pdf-viewer.js'])
@endpush

@section('content')
    {{-- 1. Kora Dark Welcome Card --}}
    <section class="pt-28 sm:pt-34 pb-6 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[960px] mx-auto rounded-[28px] sm:rounded-[34px] bg-[#0d1118] text-white p-6 sm:p-9 shadow-xl overflow-hidden">
            <div class="pointer-events-none absolute -top-24 right-0 w-[420px] h-[420px] rounded-full bg-[#2563eb]/20 blur-[110px]"></div>

            <div class="relative z-10">
                <div class="flex flex-wrap items-center gap-2.5 text-[11px] font-semibold">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-white/90 border border-white/10">
                        <span class="size-1.5 rounded-full bg-[#60a5fa]"></span>
                        <span>CV · Document PDF</span>
                    </span>
                    @if ($shareLink?->expires_at)
                        <span class="px-3 py-1 rounded-full bg-white/[0.06] text-white/65 border border-white/10">
                            Valide jusqu’au {{ $shareLink->expires_at->format('d/m/Y') }}
                        </span>
                    @endif
                </div>

                <h1 class="mt-4 text-2xl sm:text-4xl font-semibold tracking-[-0.03em] leading-tight text-white">
                    {{ $displayName }}
                </h1>
                @if (filled($basics['headline'] ?? ''))
                    <p class="mt-1.5 text-sm sm:text-base font-medium text-[#93c5fd]">
                        {{ $basics['headline'] }}
                    </p>
                @endif

                <div class="mt-5 rounded-2xl bg-white/[0.06] border border-white/10 px-4 sm:px-5 py-3.5 sm:py-4 text-xs sm:text-sm leading-relaxed text-white/85">
                    <p class="font-semibold text-white mb-1">
                        @if ($shareLink && filled($shareLink->recipient_name))
                            Bonjour {{ $shareLink->recipient_name }}@if (filled($shareLink->recipient_company)) ({{ $shareLink->recipient_company }})@endif,
                        @elseif ($shareLink && filled($shareLink->recipient_company))
                            Bonjour l’équipe {{ $shareLink->recipient_company }},
                        @else
                            Bonjour,
                        @endif
                    </p>
                    <p>{!! nl2br(e($welcomeMessage)) !!}</p>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-2.5">
                    @if ($canDownload)
                        <a
                            href="{{ route('cv.share.pdf', ['token' => $token]) }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs sm:text-sm font-semibold shadow-lg transition-colors"
                        >
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                            <span>Télécharger le PDF</span>
                        </a>
                        @if ($shareLink && $coverLetter)
                            <a
                                href="{{ route('cv.share.pack-pdf', ['token' => $token]) }}"
                                class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-full bg-white text-[#0d1118] hover:bg-[#f5f5e9] text-xs sm:text-sm font-semibold transition-colors"
                            >
                                <span>Pack CV + Lettre (PDF)</span>
                            </a>
                        @endif
                    @endif

                    <a
                        href="{{ $previewPdfUrl }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-3 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs sm:text-sm font-semibold transition-colors"
                    >
                        <span>Ouvrir en plein écran</span>
                        <x-icon-arrow direction="up-right" class="size-3.5" />
                    </a>

                    @if ($shareLink)
                        <a
                            href="{{ route('cv.share.go', ['token' => $token, 'target' => 'contact']) }}"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-3 rounded-full bg-transparent hover:bg-white/10 border border-white/15 text-white/90 text-xs sm:text-sm font-semibold transition-colors"
                        >
                            <span>Prendre contact</span>
                            <x-icon-arrow direction="up-right" class="size-3.5" />
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Official PDF Viewer (Mobile & Desktop Faithful via PDF.js) --}}
    <section class="px-3 sm:px-5 pb-14 bg-[#f5f5e9]">
        <div class="max-w-[960px] mx-auto">
            {{-- Subtle Viewer Bar --}}
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 rounded-2xl bg-white/90 border border-black/[0.06] shadow-2xs">
                <div class="flex items-center gap-2 text-xs font-semibold text-[#374151]">
                    <svg class="size-4 text-[#2563eb] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    <span data-pdf-status>Chargement du CV PDF…</span>
                </div>

                <div class="flex items-center gap-2">
                    <div class="hidden sm:inline-flex items-center bg-[#f5f5e9] border border-black/[0.06] rounded-full p-0.5 text-[11px] font-semibold text-[#0d1118]">
                        <button type="button" data-pdf-zoom-out class="px-2.5 py-1 rounded-full hover:bg-white disabled:opacity-40 cursor-pointer transition-colors" aria-label="Réduire le zoom">−</button>
                        <button type="button" data-pdf-zoom-reset class="px-2 py-1 min-w-[44px] text-center cursor-pointer" aria-label="Réinitialiser le zoom">100%</button>
                        <button type="button" data-pdf-zoom-in class="px-2.5 py-1 rounded-full hover:bg-white disabled:opacity-40 cursor-pointer transition-colors" aria-label="Agrandir le zoom">+</button>
                    </div>
                    <a
                        href="{{ $previewPdfUrl }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#f5f5e9] hover:bg-[#e8e8dc] text-[#0d1118] text-[11px] font-semibold transition-colors"
                    >
                        <span>Ouvrir le PDF</span>
                        <x-icon-arrow direction="up-right" class="size-3" />
                    </a>
                </div>
            </div>

            {{-- PDF.js Canvas Container --}}
            <div data-cv-pdf-viewer data-pdf-url="{{ $previewPdfUrl }}" class="w-full">
                {{-- Loading Skeleton --}}
                <div data-pdf-loader class="mx-auto max-w-[860px] rounded-2xl bg-white border border-black/[0.06] shadow-[0_18px_50px_rgba(13,17,24,0.08)] p-6 sm:p-10 space-y-5 animate-pulse" aria-live="polite">
                    <div class="h-7 w-1/3 rounded-lg bg-[#e8e8dc]"></div>
                    <div class="h-4 w-2/3 rounded-lg bg-[#f0f0e6]"></div>
                    <div class="h-px bg-black/[0.06]"></div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                        <div class="space-y-3">
                            <div class="h-4 w-2/3 rounded bg-[#e8e8dc]"></div>
                            <div class="h-3 w-full rounded bg-[#f0f0e6]"></div>
                            <div class="h-3 w-5/6 rounded bg-[#f0f0e6]"></div>
                            <div class="h-3 w-3/4 rounded bg-[#f0f0e6]"></div>
                        </div>
                        <div class="sm:col-span-2 space-y-3">
                            <div class="h-4 w-1/2 rounded bg-[#e8e8dc]"></div>
                            <div class="h-3 w-full rounded bg-[#f0f0e6]"></div>
                            <div class="h-3 w-11/12 rounded bg-[#f0f0e6]"></div>
                            <div class="h-3 w-4/5 rounded bg-[#f0f0e6]"></div>
                            <div class="h-4 w-2/5 rounded bg-[#e8e8dc] mt-4"></div>
                            <div class="h-3 w-full rounded bg-[#f0f0e6]"></div>
                            <div class="h-3 w-5/6 rounded bg-[#f0f0e6]"></div>
                        </div>
                    </div>
                </div>

                {{-- Rendered PDF Pages --}}
                <div data-pdf-pages class="flex flex-col items-center gap-6" hidden></div>

                {{-- Robust Fallback if PDF.js fails --}}
                <div data-pdf-fallback class="space-y-4" hidden>
                    <iframe
                        src="{{ $previewPdfUrl }}#toolbar=0&navpanes=0&view=FitH"
                        title="CV PDF de {{ $displayName }}"
                        class="w-full h-[78vh] min-h-[540px] rounded-2xl bg-white border border-black/10 shadow-lg"
                    ></iframe>
                    <div class="flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ $previewPdfUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#0d1118] text-white text-xs font-semibold">
                            <span>Ouvrir le PDF dans un nouvel onglet</span>
                            <x-icon-arrow direction="up-right" class="size-3.5" />
                        </a>
                        @if ($canDownload)
                            <a href="{{ route('cv.share.pdf', ['token' => $token]) }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#2563eb] text-white text-xs font-semibold">
                                <span>Télécharger le PDF</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <noscript>
                <div class="mt-4 space-y-3 text-center">
                    <iframe src="{{ $previewPdfUrl }}" title="CV PDF de {{ $displayName }}" class="w-full h-[78vh] rounded-2xl bg-white border border-black/10"></iframe>
                    <a href="{{ $previewPdfUrl }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#2563eb] text-white text-xs font-semibold">Ouvrir le PDF</a>
                </div>
            </noscript>
        </div>
    </section>

    {{-- 3. Portfolio Bridge (Optional Featured Case Studies) --}}
    @if ($shareLink && $shareLink->show_portfolio_bridge)
        <section class="px-3 sm:px-5 pb-14 bg-[#f5f5e9]">
            <div class="max-w-[960px] mx-auto border-t border-black/[0.08] pt-12 sm:pt-14">
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#2563eb]">Aller plus loin</p>
                <h2 class="mt-2 text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#0d1118]">
                    Découvrir mes réalisations sur zaynlondji.com
                </h2>
                <p class="mt-2 text-sm text-[#52525b] leading-relaxed max-w-2xl">
                    Explorez mes études de cas détaillées, mes offres d’accompagnement ou échangeons directement sur votre besoin.
                </p>

                @if ($featuredCaseStudies->isNotEmpty())
                    <div class="mt-7 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($featuredCaseStudies as $cs)
                            <a
                                href="{{ route('cv.share.go', ['token' => $token, 'target' => 'case-study', 'slug' => $cs->slug]) }}"
                                class="group bg-white rounded-[24px] p-5 sm:p-6 border border-black/[0.06] hover:border-[#2563eb]/50 shadow-2xs hover:shadow-md transition-all flex flex-col gap-2.5"
                            >
                                <span class="text-[10px] font-bold uppercase tracking-[0.1em] text-[#2563eb]">{{ $cs->category ?: 'Étude de cas' }}</span>
                                <h3 class="text-[15px] font-semibold text-[#0d1118] leading-snug group-hover:text-[#2563eb] transition-colors">
                                    {{ $cs->title }}
                                </h3>
                                @if (filled($cs->summary))
                                    <p class="text-xs text-[#616161] leading-relaxed">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($cs->summary), 130) }}
                                    </p>
                                @endif
                                <span class="mt-auto pt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-[#0d1118] group-hover:text-[#2563eb]">
                                    <span>Voir le projet</span>
                                    <x-icon-arrow direction="up-right" class="size-3.5" />
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="mt-7 flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('cv.share.go', ['token' => $token, 'target' => 'contact']) }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs sm:text-sm font-semibold transition-colors">
                        <span>Prendre contact</span>
                        <x-icon-arrow direction="up-right" class="size-3.5" />
                    </a>
                    <a href="{{ route('cv.share.go', ['token' => $token, 'target' => 'case-studies']) }}" class="inline-flex items-center px-5 py-2.5 rounded-full bg-[#0d1118] hover:bg-[#1a2230] text-white text-xs sm:text-sm font-semibold transition-colors">
                        Toutes les études de cas
                    </a>
                    <a href="{{ route('cv.share.go', ['token' => $token, 'target' => 'services']) }}" class="inline-flex items-center px-5 py-2.5 rounded-full bg-white hover:bg-[#f7f7ed] border border-black/[0.1] text-[#0d1118] text-xs sm:text-sm font-semibold transition-colors">
                        Découvrir les services
                    </a>
                    <a href="{{ route('cv.share.go', ['token' => $token, 'target' => 'about']) }}" class="inline-flex items-center px-5 py-2.5 rounded-full bg-white hover:bg-[#f7f7ed] border border-black/[0.1] text-[#0d1118] text-xs sm:text-sm font-semibold transition-colors">
                        À propos
                    </a>
                </div>
            </div>
        </section>
    @endif
@endsection
