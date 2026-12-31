@extends('layouts.proposal')

@php
    $site = \App\Models\SiteSetting::allKeyed();
    $authorAvatar = \App\Models\SiteSetting::authorAvatarUrl($site);
    $authorAvatarClass = \App\Models\SiteSetting::authorAvatarObjectClass($site);
    $authorBio = \App\Models\SiteSetting::authorBio($site);
    $clientLabel = $proposal->displayClientLabel();

    $highlights = array_values(array_filter((array) ($proposal->key_highlights ?? []), 'is_array'));
    $goals = \App\Models\Proposal::normalizeStringList($proposal->understood_goals ?? []);
    $beforePoints = \App\Models\Proposal::normalizeStringList($proposal->reframing_before_points ?? []);
    $afterPoints = \App\Models\Proposal::normalizeStringList($proposal->reframing_after_points ?? []);
    $bricks = array_values(array_filter((array) ($proposal->bricks ?? []), 'is_array'));
    $phases = array_values(array_filter((array) ($proposal->roadmap_phases ?? []), 'is_array'));
    $customProofs = array_values(array_filter((array) ($proposal->custom_proofs ?? []), 'is_array'));
    $caseStudies = $proposal->caseStudies ?? collect();
    $questions = $proposal->normalizedQuestions();
    $budgetOptions = array_values(array_filter((array) ($proposal->budget_options ?? []), 'is_array'));
    $hasFeedbackSection = ($proposal->show_budget && count($budgetOptions) > 0) || ($proposal->show_questions && count($questions) > 0);
    $ctaLabel = filled($proposal->whatsapp_cta_label) ? $proposal->whatsapp_cta_label : 'Répondre sur WhatsApp';
    $directWhatsappUrl = route('proposals.whatsapp', ['slug' => $proposal->slug]);
    $reframingImageUrl = $proposal->resolveMediaUrl($proposal->reframing_image);
    $introMedia = $proposal->introMedia();
@endphp

@section('title', 'Proposition pour '.$clientLabel.' | Zayn LONDJI')
@section('meta_description', $proposal->hero_subtitle ?: ('Plan d’action stratégique personnalisé pour '.$clientLabel.'.'))
@section('client_badge', $proposal->company_name ?: $proposal->client_name)

@section('content')
    <div x-data="{ lightboxSrc: null, lightboxAlt: '' }" @keydown.escape.window="lightboxSrc = null">
        {{-- 1. HERO SOMBRE KORA --}}
        <section class="{{ $isPreview ? 'pt-28 sm:pt-32' : 'pt-20 sm:pt-28' }} pb-8 px-3 sm:px-5 bg-[#f5f5e9]">
            <div class="relative max-w-[960px] mx-auto rounded-[28px] sm:rounded-[36px] bg-[#0d1118] text-white p-6 sm:p-10 lg:p-12 shadow-[0_24px_60px_rgba(13,17,24,0.18)] overflow-hidden">
                <div class="pointer-events-none absolute -top-24 right-0 w-[380px] h-[380px] rounded-full bg-[#2563eb]/22 blur-[110px]"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-16 w-[260px] h-[260px] rounded-full bg-[#2563eb]/12 blur-[90px]"></div>

                <div class="relative z-10">
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-white border border-white/12">
                            <span class="size-1.5 rounded-full bg-[#60a5fa]"></span>
                            <span>Proposition stratégique</span>
                        </span>
                        @if (filled($proposal->sector))
                            <span class="px-3 py-1 rounded-full bg-white/[0.06] text-white/80 border border-white/10">
                                {{ $proposal->sector }}
                            </span>
                        @endif
                        @if ($proposal->expires_at)
                            <span class="px-3 py-1 rounded-full bg-amber-400/15 text-amber-200 border border-amber-300/20">
                                Valide jusqu’au {{ $proposal->expires_at->format('d/m/Y') }}
                            </span>
                        @endif
                    </div>

                    <p class="mt-5 text-xs sm:text-sm font-medium text-[#93c5fd]">
                        Préparée pour {{ $clientLabel }}
                    </p>

                    <h1 class="mt-2 text-[26px] sm:text-4xl lg:text-[42px] font-semibold tracking-[-0.03em] leading-[1.12] text-white">
                        {{ $proposal->title }}
                    </h1>

                    @if (filled($proposal->hero_subtitle))
                        <p class="mt-4 text-sm sm:text-base leading-relaxed text-white/75 max-w-2xl">
                            {{ $proposal->hero_subtitle }}
                        </p>
                    @endif

                    @if (filled($proposal->intro_message))
                        <div class="mt-6 rounded-2xl bg-white/[0.06] border border-white/10 p-4 sm:p-5">
                            <div class="flex items-start gap-3.5">
                                <img
                                    src="{{ $authorAvatar }}"
                                    alt="Zayn LONDJI"
                                    width="44"
                                    height="44"
                                    class="size-10 sm:size-11 rounded-full object-cover {{ $authorAvatarClass }} ring-2 ring-white/15 shrink-0"
                                >
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm leading-relaxed text-white/90">
                                        {!! nl2br(e($proposal->intro_message)) !!}
                                    </p>
                                    <p class="mt-2 text-[11px] font-semibold text-white/60">
                                        Zayn LONDJI · <span class="font-normal">{{ $authorBio }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($introMedia !== null)
                        <div class="mt-5 rounded-2xl bg-white/[0.06] border border-white/12 p-4 sm:p-5">
                            @if ($introMedia['type'] === 'audio')
                                <div class="flex items-center gap-3 mb-3">
                                    <span class="size-9 rounded-full bg-[#2563eb] text-white flex items-center justify-center shrink-0">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/></svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-xs sm:text-sm font-semibold text-white truncate">{{ $introMedia['label'] }}</div>
                                        <div class="text-[11px] text-white/60">Écouter l’introduction personnalisée</div>
                                    </div>
                                </div>
                                <audio controls preload="metadata" class="w-full h-10">
                                    <source src="{{ $introMedia['url'] }}">
                                    Votre navigateur ne supporte pas la lecture audio.
                                </audio>
                            @elseif ($introMedia['type'] === 'mp4')
                                <div class="text-xs font-semibold text-[#93c5fd] mb-2.5">{{ $introMedia['label'] }}</div>
                                <video controls playsinline preload="metadata" class="w-full rounded-xl bg-black aspect-video">
                                    <source src="{{ $introMedia['url'] }}">
                                    Votre navigateur ne supporte pas la lecture vidéo.
                                </video>
                            @else
                                <div x-data="{ playing: false }">
                                    <button
                                        x-show="!playing"
                                        type="button"
                                        @click="playing = true"
                                        class="group w-full overflow-hidden rounded-xl bg-[#111827]/80 hover:bg-[#111827] border border-white/10 text-left transition-colors cursor-pointer"
                                    >
                                        @if (! empty($introMedia['thumbnail']))
                                            <div class="relative aspect-video w-full overflow-hidden bg-black">
                                                <img
                                                    src="{{ $introMedia['thumbnail'] }}"
                                                    alt="{{ $introMedia['label'] }}"
                                                    loading="lazy"
                                                    decoding="async"
                                                    class="w-full h-full object-cover opacity-85 group-hover:opacity-100 group-hover:scale-[1.02] transition-all duration-300"
                                                >
                                                <div class="absolute inset-0 bg-gradient-to-t from-[#0d1118]/90 via-[#0d1118]/25 to-transparent"></div>
                                                <span class="absolute inset-0 flex items-center justify-center">
                                                    <span class="size-14 rounded-full bg-[#2563eb] group-hover:bg-[#1d4ed8] text-white flex items-center justify-center shadow-[0_10px_30px_rgba(37,99,235,0.45)] transition-transform group-hover:scale-105">
                                                        <svg class="size-6 ml-0.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                                                    </span>
                                                </span>
                                                <div class="absolute inset-x-0 bottom-0 p-3.5 sm:p-4 flex items-end justify-between gap-3">
                                                    <div class="min-w-0">
                                                        <div class="text-xs sm:text-sm font-semibold text-white truncate">{{ $introMedia['label'] }}</div>
                                                        <div class="text-[11px] text-white/75 mt-0.5">Cliquer pour lire la capsule vidéo</div>
                                                    </div>
                                                    <span class="hidden sm:inline-flex px-3 py-1 rounded-full bg-white/15 backdrop-blur-sm text-[11px] font-semibold text-white shrink-0">
                                                        Lire
                                                    </span>
                                                </div>
                                            </div>
                                        @else
                                            <div class="flex items-center justify-between gap-4 px-4 py-4 sm:px-5 sm:py-5">
                                                <div class="flex items-center gap-3.5 min-w-0">
                                                    <span class="size-12 rounded-full bg-[#2563eb] group-hover:bg-[#1d4ed8] text-white flex items-center justify-center shrink-0 shadow-lg transition-colors">
                                                        <svg class="size-5 ml-0.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <div class="text-xs sm:text-sm font-semibold text-white truncate">{{ $introMedia['label'] }}</div>
                                                        <div class="text-[11px] text-white/65 mt-0.5">Cliquer pour lire la capsule vidéo</div>
                                                    </div>
                                                </div>
                                                <span class="hidden sm:inline-flex px-3 py-1 rounded-full bg-white/10 text-[11px] font-semibold text-white/85 shrink-0">
                                                    Lire
                                                </span>
                                            </div>
                                        @endif
                                    </button>
                                    <div x-show="playing" x-cloak class="space-y-2.5">
                                        <div class="aspect-video w-full overflow-hidden rounded-xl bg-black">
                                            <template x-if="playing">
                                                <iframe
                                                    src="{{ $introMedia['url'] }}"
                                                    title="{{ $introMedia['label'] }}"
                                                    class="w-full h-full border-0"
                                                    referrerpolicy="strict-origin-when-cross-origin"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                                    allowfullscreen
                                                    loading="lazy"
                                                ></iframe>
                                            </template>
                                        </div>
                                        @if (filled($proposal->intro_media_url))
                                            <div class="flex justify-end">
                                                <a
                                                    href="{{ $proposal->intro_media_url }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="group inline-flex items-center gap-1.5 text-[11px] font-medium text-white/65 hover:text-[#93c5fd] transition-colors"
                                                >
                                                    <span>Ouvrir la vidéo directement</span>
                                                    <x-icon-arrow direction="up-right" class="size-3" />
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if (count($highlights) > 0)
                        @php
                            $highlightsGridClass = match (min(3, count($highlights))) {
                                1 => 'sm:grid-cols-1',
                                2 => 'sm:grid-cols-2',
                                default => 'sm:grid-cols-3',
                            };
                        @endphp
                        <div class="mt-6 grid grid-cols-1 {{ $highlightsGridClass }} gap-3">
                            @foreach ($highlights as $highlight)
                                <div class="rounded-2xl bg-white/[0.05] border border-white/10 px-4 py-3">
                                    <div class="text-[10px] uppercase tracking-wider text-white/50 font-semibold">
                                        {{ $highlight['label'] ?? '' }}
                                    </div>
                                    <div class="mt-1 text-xs sm:text-sm font-semibold text-white">
                                        {{ $highlight['value'] ?? '' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a
                            href="{{ $hasFeedbackSection ? '#cadrage' : $directWhatsappUrl }}"
                            class="group inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-3 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs sm:text-sm font-semibold shadow-lg transition-colors"
                        >
                            <span>{{ $hasFeedbackSection ? 'Découvrir & répondre' : $ctaLabel }}</span>
                            <x-icon-arrow :direction="$hasFeedbackSection ? 'right' : 'up-right'" class="size-3.5" />
                        </a>

                        @if (count($bricks) > 0)
                            <a
                                href="#plan-action"
                                class="inline-flex items-center justify-center min-h-[44px] px-4 py-3 rounded-full bg-white/10 hover:bg-white/15 border border-white/15 text-white text-xs sm:text-sm font-medium transition-colors"
                            >
                                Voir le plan d’action
                            </a>
                        @endif

                        @if ($proposal->allow_pdf_download)
                            <a
                                href="{{ $isPreview ? $proposal->adminPdfUrl() : $proposal->pdfUrl() }}"
                                class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-3 rounded-full bg-white/[0.06] hover:bg-white/12 border border-white/15 text-white/90 text-xs sm:text-sm font-medium transition-colors"
                            >
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                <span>Télécharger en PDF</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. CE QUE J’AI COMPRIS --}}
        @if (filled($proposal->understood_context) || count($goals) > 0)
            <section class="py-8 sm:py-12 px-3 sm:px-5">
                <div class="max-w-[960px] mx-auto rounded-[28px] sm:rounded-[32px] bg-white border border-[#0d1118]/6 p-6 sm:p-10 shadow-[0_12px_35px_rgba(13,17,24,0.04)]">
                    <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-[#2563eb]">
                        <span class="size-1.5 rounded-full bg-[#2563eb]"></span>
                        <span>Diagnostic rapide</span>
                    </div>
                    <h2 class="mt-2.5 text-xl sm:text-3xl font-semibold tracking-[-0.025em] text-[#0d1118]">
                        Ce que j’ai compris de votre besoin
                    </h2>

                    @if (filled($proposal->understood_context))
                        <div class="mt-4 text-sm sm:text-[15px] leading-relaxed text-[#0d1118]/80 space-y-3 [&_strong]:font-semibold [&_strong]:text-[#0d1118] [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_a]:text-[#2563eb] [&_a]:underline">
                            {!! $proposal->renderMarkdown($proposal->understood_context) !!}
                        </div>
                    @endif

                    @if (count($goals) > 0)
                        <div class="mt-6 pt-6 border-t border-[#0d1118]/8">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#0d1118]/50 mb-3">
                                Les résultats prioritaires visés
                            </h3>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($goals as $goal)
                                    <li class="flex items-start gap-2.5 rounded-2xl bg-[#f5f5e9]/70 px-4 py-3 text-xs sm:text-sm font-medium text-[#0d1118]">
                                        <span class="mt-1 size-2 rounded-full bg-[#2563eb] shrink-0"></span>
                                        <span>{{ $goal }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- 3. RECADRAGE PÉDAGOGIQUE AVANT / APRÈS --}}
        @if ($proposal->show_reframing && (count($beforePoints) > 0 || count($afterPoints) > 0))
            <section class="py-8 sm:py-12 px-3 sm:px-5">
                <div class="max-w-[960px] mx-auto">
                    <div class="px-2 sm:px-1 mb-6">
                        <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-[#2563eb]">
                            <span class="size-1.5 rounded-full bg-[#2563eb]"></span>
                            <span>La bonne méthode</span>
                        </div>
                        <h2 class="mt-2 text-xl sm:text-3xl font-semibold tracking-[-0.025em] text-[#0d1118]">
                            {{ $proposal->reframing_title ?: 'Pourquoi poser les fondations avant d’accélérer' }}
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                        {{-- Before --}}
                        <div class="rounded-[26px] bg-white border border-[#0d1118]/8 p-6 sm:p-7">
                            <span class="inline-flex items-center px-3 py-1 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold">
                                Sans structure
                            </span>
                            <h3 class="mt-3 text-lg font-semibold tracking-[-0.02em] text-[#0d1118]">
                                {{ $proposal->reframing_before_title ?: 'Approche réflexe' }}
                            </h3>
                            <ul class="mt-4 space-y-2.5">
                                @foreach ($beforePoints as $point)
                                    <li class="flex items-start gap-2.5 text-xs sm:text-sm text-[#0d1118]/70 leading-relaxed">
                                        <svg class="size-4 text-rose-500 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                        <span>{{ $point }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        {{-- After --}}
                        <div class="rounded-[26px] bg-[#0d1118] text-white p-6 sm:p-7 shadow-[0_18px_40px_rgba(13,17,24,0.14)]">
                            <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#2563eb] text-white text-[11px] font-bold">
                                Recommandé
                            </span>
                            <h3 class="mt-3 text-lg font-semibold tracking-[-0.02em] text-white">
                                {{ $proposal->reframing_after_title ?: 'Approche structurée' }}
                            </h3>
                            <ul class="mt-4 space-y-2.5">
                                @foreach ($afterPoints as $point)
                                    <li class="flex items-start gap-2.5 text-xs sm:text-sm text-white/85 leading-relaxed">
                                        <svg class="size-4 text-[#60a5fa] mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                        <span>{{ $point }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    @if (filled($proposal->reframing_takeaway))
                        <div class="mt-4 rounded-2xl bg-[#2563eb]/8 border border-[#2563eb]/20 px-5 py-4 text-xs sm:text-sm font-medium text-[#0d1118] leading-relaxed">
                            <span class="font-bold text-[#2563eb]">À retenir :</span> {{ $proposal->reframing_takeaway }}
                        </div>
                    @endif

                    @if ($reframingImageUrl)
                        <div class="mt-5">
                            <button
                                type="button"
                                @click="lightboxSrc = @js($reframingImageUrl); lightboxAlt = @js($proposal->reframing_title ?: 'Schéma explicatif')"
                                class="block w-full overflow-hidden rounded-[24px] border border-[#0d1118]/10 bg-white p-2 shadow-sm hover:border-[#2563eb]/40 transition-colors cursor-zoom-in"
                            >
                                <img
                                    src="{{ $reframingImageUrl }}"
                                    alt="{{ $proposal->reframing_title ?: 'Schéma explicatif' }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-full h-auto rounded-[18px] object-cover"
                                >
                            </button>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- 4. BRIQUES D’OFFRES COMBINABLES (LIVEWIRE 4) --}}
        @livewire('proposal-brick-selector', ['proposal' => $proposal])

        {{-- 5. ROADMAP DYNAMIQUE PAR PHASES (LIVEWIRE 4) --}}
        @livewire('proposal-roadmap', ['proposal' => $proposal])

        {{-- 6. PREUVES & ÉTUDES DE CAS --}}
        @if ($caseStudies->isNotEmpty() || count($customProofs) > 0)
            <section class="py-8 sm:py-12 px-3 sm:px-5">
                <div class="max-w-[960px] mx-auto">
                    <div class="px-2 sm:px-1 mb-6">
                        <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-[#2563eb]">
                            <span class="size-1.5 rounded-full bg-[#2563eb]"></span>
                            <span>Preuves terrain</span>
                        </div>
                        <h2 class="mt-2 text-xl sm:text-3xl font-semibold tracking-[-0.025em] text-[#0d1118]">
                            Projets similaires & réalisations concrètes
                        </h2>
                    </div>

                    @if ($caseStudies->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                            @foreach ($caseStudies as $caseStudy)
                                @php
                                    $coverUrl = $caseStudy->cover_image ? asset(ltrim($caseStudy->cover_image, '/')) : null;
                                    $metrics = array_slice((array) ($caseStudy->metrics ?? []), 0, 2);
                                @endphp
                                <article class="flex flex-col rounded-[26px] bg-white border border-[#0d1118]/7 overflow-hidden shadow-[0_10px_28px_rgba(13,17,24,0.04)]">
                                    @if ($coverUrl)
                                        <div class="aspect-[16/10] bg-[#f7f7ed] overflow-hidden">
                                            <img
                                                src="{{ $coverUrl }}"
                                                alt="{{ $caseStudy->client_name }}"
                                                loading="lazy"
                                                decoding="async"
                                                class="w-full h-full object-cover"
                                            >
                                        </div>
                                    @endif
                                    <div class="p-5 sm:p-6 flex flex-col flex-1">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#2563eb]">
                                            {{ $caseStudy->industry }}
                                        </div>
                                        <h3 class="mt-1.5 text-base sm:text-lg font-semibold tracking-[-0.02em] text-[#0d1118]">
                                            {{ $caseStudy->client_name }}
                                        </h3>
                                        <p class="mt-2 text-xs sm:text-sm text-[#0d1118]/70 leading-relaxed flex-1">
                                            {{ $caseStudy->pivot->relevance_note ?: \Illuminate\Support\Str::limit((string) $caseStudy->summary, 150) }}
                                        </p>

                                        @if (count($metrics) > 0)
                                            <div class="mt-4 pt-4 border-t border-[#0d1118]/8 grid grid-cols-2 gap-3">
                                                @foreach ($metrics as $metric)
                                                    <div>
                                                        <div class="text-base font-bold text-[#0d1118]">
                                                            {{ $metric['value'] ?? '' }}{{ $metric['suffix'] ?? '' }}
                                                        </div>
                                                        <div class="text-[11px] text-[#0d1118]/55 leading-snug">
                                                            {{ \Illuminate\Support\Str::limit((string) ($metric['label'] ?? ''), 55) }}
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                        <a
                                            href="{{ route('proposals.case-study', ['slug' => $proposal->slug, 'caseStudy' => $caseStudy->slug]) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="group mt-5 inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563eb] hover:text-[#1d4ed8]"
                                        >
                                            <span>Voir l’étude de cas</span>
                                            <x-icon-arrow direction="up-right" class="size-3.5" />
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    @if (count($customProofs) > 0)
                        <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                            @foreach ($customProofs as $proof)
                                @php
                                    $proofImg = $proposal->resolveMediaUrl($proof['image'] ?? null);
                                    $proofMedia = $proposal->resolveProofMedia($proof);
                                    $proofCategory = (string) ($proof['category'] ?? '');
                                    $proofCategoryLabel = \App\Models\ProposalProof::CATEGORIES[$proofCategory] ?? null;
                                    $proofBadgeClass = match ($proofCategory) {
                                        'seo_serp' => 'bg-blue-50 text-[#2563eb]',
                                        'ads_campaign' => 'bg-indigo-50 text-indigo-700',
                                        'flyer_visual' => 'bg-amber-50 text-amber-800',
                                        'ai_video' => 'bg-[#0d1118] text-white',
                                        'website_mockup' => 'bg-sky-50 text-sky-800',
                                        default => 'bg-[#f5f5e9] text-[#0d1118]/75',
                                    };
                                    $isVertical = (bool) ($proofMedia['is_vertical'] ?? (($proof['media_aspect'] ?? '') === '9:16'));
                                    $posterUrl = $proofImg ?: ($proofMedia['thumbnail'] ?? null);
                                    $externalUrl = trim((string) ($proof['external_url'] ?? ''));
                                    $safeExternalUrl = \Illuminate\Support\Str::startsWith($externalUrl, ['http://', 'https://']) ? $externalUrl : null;
                                @endphp
                                <article class="flex flex-col rounded-[26px] bg-white border border-[#0d1118]/7 p-5 sm:p-6 shadow-[0_10px_28px_rgba(13,17,24,0.04)]">
                                    @if ($proofMedia !== null)
                                        <div class="mb-4 {{ $isVertical ? 'max-w-[260px] mx-auto w-full' : 'w-full' }}">
                                            @if ($proofMedia['type'] === 'mp4')
                                                <video
                                                    controls
                                                    playsinline
                                                    preload="metadata"
                                                    @if ($proofImg) poster="{{ $proofImg }}" @endif
                                                    class="w-full rounded-2xl bg-black {{ $isVertical ? 'aspect-[9/16]' : 'aspect-video' }}"
                                                >
                                                    <source src="{{ $proofMedia['url'] }}">
                                                </video>
                                            @else
                                                <div x-data="{ playing: false }">
                                                    <button
                                                        x-show="!playing"
                                                        type="button"
                                                        @click="playing = true"
                                                        class="group relative block w-full overflow-hidden rounded-2xl bg-[#0d1118] {{ $isVertical ? 'aspect-[9/16]' : 'aspect-video' }} cursor-pointer"
                                                    >
                                                        @if ($posterUrl)
                                                            <img
                                                                src="{{ $posterUrl }}"
                                                                alt="{{ $proof['title'] ?? 'Vidéo' }}"
                                                                loading="lazy"
                                                                decoding="async"
                                                                class="w-full h-full object-cover opacity-85 group-hover:opacity-100 group-hover:scale-[1.02] transition-all duration-300"
                                                            >
                                                        @endif
                                                        <div class="absolute inset-0 bg-[#0d1118]/35 group-hover:bg-[#0d1118]/20 transition-colors"></div>
                                                        <span class="absolute inset-0 flex items-center justify-center">
                                                            <span class="size-13 rounded-full bg-[#2563eb] group-hover:bg-[#1d4ed8] text-white flex items-center justify-center shadow-[0_10px_26px_rgba(37,99,235,0.45)] transition-transform group-hover:scale-105">
                                                                <svg class="size-5 ml-0.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                                                            </span>
                                                        </span>
                                                        <span class="absolute bottom-2.5 right-2.5 px-2.5 py-1 rounded-full bg-[#0d1118]/80 backdrop-blur-sm text-[10px] font-semibold text-white">
                                                            Lire la vidéo
                                                        </span>
                                                    </button>
                                                    <div x-show="playing" x-cloak class="w-full overflow-hidden rounded-2xl bg-black {{ $isVertical ? 'aspect-[9/16]' : 'aspect-video' }}">
                                                        <template x-if="playing">
                                                            <iframe
                                                                src="{{ $proofMedia['url'] }}"
                                                                title="{{ $proof['title'] ?? 'Preuve vidéo' }}"
                                                                class="w-full h-full border-0"
                                                                referrerpolicy="strict-origin-when-cross-origin"
                                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                                                allowfullscreen
                                                                loading="lazy"
                                                            ></iframe>
                                                        </template>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @elseif ($proofImg)
                                        <button
                                            type="button"
                                            @click="lightboxSrc = @js($proofImg); lightboxAlt = @js($proof['title'] ?? 'Preuve visuelle')"
                                            class="group relative block w-full mb-4 overflow-hidden rounded-2xl border border-[#0d1118]/8 bg-[#f7f7ed] cursor-zoom-in"
                                        >
                                            <img
                                                src="{{ $proofImg }}"
                                                alt="{{ $proof['title'] ?? 'Preuve visuelle' }}"
                                                loading="lazy"
                                                decoding="async"
                                                class="w-full h-auto object-contain max-h-[420px] mx-auto"
                                            >
                                            <span class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#0d1118]/80 text-white text-[10px] font-semibold backdrop-blur-sm group-hover:bg-[#2563eb] transition-colors">
                                                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                                                <span>Agrandir</span>
                                            </span>
                                        </button>
                                    @endif

                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($proofCategoryLabel)
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $proofBadgeClass }}">
                                                {{ $proofCategoryLabel }}
                                            </span>
                                        @endif
                                        @if (filled($proof['result_label'] ?? null))
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                                                {{ $proof['result_label'] }}
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="mt-2.5 text-base font-semibold text-[#0d1118]">{{ $proof['title'] ?? '' }}</h3>
                                    @if (filled($proof['context'] ?? null))
                                        <p class="mt-1.5 text-xs sm:text-sm text-[#0d1118]/70 leading-relaxed flex-1">{{ $proof['context'] }}</p>
                                    @endif
                                    @if (filled($proof['caption'] ?? null))
                                        <p class="mt-2 text-[11px] text-[#0d1118]/50">{{ $proof['caption'] }}</p>
                                    @endif

                                    @if ($safeExternalUrl)
                                        <a
                                            href="{{ $safeExternalUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="group mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563eb] hover:text-[#1d4ed8]"
                                        >
                                            <span>Consulter le lien</span>
                                            <x-icon-arrow direction="up-right" class="size-3.5" />
                                        </a>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- 7. OPTIONS BUDGÉTAIRES + QUESTIONS DE CADRAGE (LIVEWIRE 4) --}}
        <section id="cadrage" class="py-8 sm:py-12 px-3 sm:px-5 scroll-mt-20">
            <div class="max-w-[960px] mx-auto">
                @livewire('proposal-feedback-form', ['proposal' => $proposal, 'isPreview' => $isPreview])
            </div>
        </section>

        {{-- Mobile Sticky Bottom Dock (Kora style, synced with options & budget) --}}
        <div
            x-data="{ waUrl: @js($directWhatsappUrl) }"
            @proposal-whatsapp-url-updated.window="if ($event.detail?.url) waUrl = $event.detail.url"
            class="fixed bottom-3 inset-x-3 z-40 sm:hidden"
        >
            <div class="max-w-[460px] mx-auto flex items-center gap-2 p-1.5 rounded-full bg-[#0d1118]/95 backdrop-blur-md border border-white/10 shadow-[0_14px_34px_rgba(13,17,24,0.32)]">
                @if ($hasFeedbackSection)
                    <a
                        href="#cadrage"
                        class="inline-flex items-center justify-center min-h-[42px] px-4 rounded-full bg-white/10 text-white text-xs font-semibold shrink-0"
                    >
                        Cadrage
                    </a>
                @endif
                <a
                    :href="waUrl"
                    href="{{ $directWhatsappUrl }}"
                    class="group flex-1 inline-flex items-center justify-center gap-1.5 min-h-[42px] px-4 rounded-full bg-[#2563eb] text-white text-xs font-semibold"
                >
                    <span>{{ $ctaLabel }}</span>
                    <x-icon-arrow direction="up-right" class="size-3.5" />
                </a>
            </div>
        </div>

        {{-- Lightweight Lightbox --}}
        <div
            x-show="lightboxSrc"
            x-cloak
            x-transition.opacity
            @click="lightboxSrc = null"
            class="fixed inset-0 z-[80] bg-[#0d1118]/90 backdrop-blur-sm p-4 sm:p-8 flex items-center justify-center"
        >
            <button
                type="button"
                @click="lightboxSrc = null"
                aria-label="Fermer l’image"
                class="absolute top-4 right-4 size-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center"
            >
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
            <img :src="lightboxSrc" :alt="lightboxAlt" @click.stop class="max-w-full max-h-[88vh] rounded-2xl shadow-2xl object-contain">
        </div>
    </div>
@endsection
