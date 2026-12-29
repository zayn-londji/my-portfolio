{{-- ========================================================
     4. KORA HOW WE WORK — REAL PHOTO SPOTLIGHT + EXACT SOFT-FRAME 4-PHASE ACCORDION
    ======================================================== --}}
@php
    $phases = [
        [
            'num' => '01',
            'title' => 'Diagnostic',
            'desc' => 'Nous analysons votre marché, votre présence actuelle, vos campagnes et vos processus internes pour identifier les leviers les plus rentables.',
            'icon' => 'M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z',
        ],
        [
            'num' => '02',
            'title' => 'Plan d’action',
            'desc' => 'Vous validez une feuille de route claire : objectifs, livrables, calendrier et budget avant le moindre lancement.',
            'icon' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z',
        ],
        [
            'num' => '03',
            'title' => 'Déploiement',
            'desc' => 'Je conçois et coordonne la mise en place (site, SEO, publicité, outil interne ou automatisation) avec des points d’étape réguliers.',
            'icon' => 'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63',
        ],
        [
            'num' => '04',
            'title' => 'Mesure & autonomie',
            'desc' => 'Nous suivons les indicateurs clés et je forme vos équipes afin que vous restiez pleinement propriétaires et autonomes.',
            'icon' => 'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25',
        ],
    ];
@endphp

<section id="methode" class="relative bg-[#f5f5e9] py-20 sm:py-28 px-2.5 sm:px-6 lg:px-8">
    <div class="max-w-[1440px] mx-auto">
        {{-- PART 1: Kora Photographic Showreel / Method Card --}}
        <div data-reveal class="relative rounded-[28px] sm:rounded-[44px] bg-[#0d1118] text-white overflow-hidden h-[420px] sm:h-[520px] lg:h-[580px] p-5 sm:p-12 lg:p-14 flex flex-col justify-between shadow-2xl group border border-black/10">
            <img src="{{ asset('images/editorial/method-workspace.webp') }}" alt="Espace de travail stratégique minimaliste et architectural" width="1344" height="756" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover brightness-[0.72] group-hover:scale-[1.03] transition-transform duration-700">
            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-black/40 pointer-events-none"></div>

            <div class="relative z-10 flex items-center justify-between">
                <span class="font-display text-xl font-extrabold text-white">ZL<span class="text-[#60a5fa]">.</span></span>
            </div>

            <div class="relative z-10 my-auto flex justify-center">
                <a href="{{ route('case-studies.index') }}" class="size-20 sm:size-24 rounded-full backdrop-blur-md bg-white/25 hover:bg-[#2563eb] border border-white/50 flex items-center justify-center transition-all duration-300 hover:scale-110 shadow-2xl" aria-label="Découvrir nos réalisations">
                    <svg class="size-8 text-white translate-x-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5.14v14l11-7-11-7z"/></svg>
                </a>
            </div>

            <div class="relative z-10">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full backdrop-blur-md bg-white/20 border border-white/30 text-white text-xs font-medium mb-3">
                    Méthode d’intervention
                </span>
                <h3 class="text-3xl sm:text-4xl lg:text-[2.75rem] font-semibold tracking-tight leading-tight">Une exécution structurée, du diagnostic aux résultats</h3>
                <p class="mt-1.5 text-sm sm:text-base text-white/85">Un interlocuteur unique pour aligner stratégie, acquisition, site web et outils internes.</p>
            </div>
        </div>

        {{-- PART 2: Exact Kora Soft-Frame 4-Phase Horizontal Accordion --}}
        <div class="mt-20 sm:mt-28" x-data="{ active: 3 }">
            <div data-reveal class="max-w-[820px]">
                <h2 class="text-3xl sm:text-4xl lg:text-[2.85rem] font-semibold text-[#242424] tracking-[-0.035em] leading-[1.16]">
                    Un accompagnement simple, étape par étape.
                </h2>
                <p class="mt-4 text-base sm:text-lg text-[#616161]">
                    Nous commençons par comprendre votre activité, puis nous avançons sur les priorités définies ensemble.
                </p>
            </div>

            {{-- Kora Signature Soft Outer Container --}}
            <div data-reveal class="mt-10 rounded-[28px] sm:rounded-[34px] bg-[#f7f7ed] border border-black/[0.05] p-2.5 sm:p-3 shadow-xs">
                <div class="flex flex-col lg:flex-row gap-3">
                    @foreach ($phases as $index => $phase)
                        <div
                            @click="active = {{ $index }}"
                            @mouseenter="active = {{ $index }}"
                            :class="active === {{ $index }}
                                ? 'lg:flex-[2.5] bg-[#1c1c1c] text-white shadow-xl border-transparent'
                                : 'lg:flex-1 bg-white text-[#242424] border-black/[0.04] hover:border-black/10'"
                            class="kora-phase-card cursor-pointer rounded-[22px] sm:rounded-[26px] border p-5 sm:p-7 flex flex-col justify-between min-h-[270px] lg:min-h-[360px]"
                        >
                            {{-- Top Row: Phase 0X + 4-dot indicator --}}
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-medium" :class="active === {{ $index }} ? 'text-white/60' : 'text-[#9c9c9c]'">
                                    Phase <strong :class="active === {{ $index }} ? 'text-white' : 'text-[#242424]'">{{ $phase['num'] }}</strong>
                                </span>
                                <div class="flex items-center gap-1.5">
                                    @for ($d = 0; $d < 4; $d++)
                                        <span :class="{{ $d }} === {{ $index }}
                                            ? 'bg-[#2563eb]'
                                            : (active === {{ $index }} ? 'bg-white/25' : 'bg-black/15')"
                                            class="size-1.5 rounded-full transition-colors duration-300"></span>
                                    @endfor
                                </div>
                            </div>

                            {{-- Bottom Content: Icon Badge + Title + Description --}}
                            <div class="mt-auto pt-10">
                                <div :class="active === {{ $index }} ? 'bg-[#2563eb] text-white' : 'bg-[#f5f5e9] text-[#242424]'"
                                     class="size-10 rounded-full flex items-center justify-center mb-4 transition-colors duration-300">
                                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $phase['icon'] }}"/></svg>
                                </div>

                                <h3 class="text-xl sm:text-2xl font-semibold tracking-tight">{{ $phase['title'] }}</h3>

                                <p x-show="active === {{ $index }}" x-transition.opacity.duration.300ms class="mt-2.5 text-xs sm:text-sm text-white/75 leading-relaxed max-w-md">
                                    {{ $phase['desc'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- PART 3: Dark 3-Column Execution Strip --}}
            <div data-reveal class="mt-16">
                <h3 class="text-2xl sm:text-3xl lg:text-[2.2rem] font-semibold tracking-[-0.03em] text-[#242424] max-w-2xl mb-6 leading-tight">
                    Un pilotage orienté résultats,
                    <span class="text-[#8a8a82] font-normal">adapté aux réalités de votre organisation.</span>
                </h3>

                <div class="rounded-[26px] sm:rounded-[30px] bg-[#1c1c1c] text-white p-5 sm:p-10 grid grid-cols-1 md:grid-cols-3 gap-8 shadow-xl">
                    <div>
                        <span class="inline-flex size-9 rounded-xl bg-white/10 text-[#60a5fa] items-center justify-center text-xs font-bold mb-4">01</span>
                        <h4 class="text-base font-semibold">Suivi transparent</h4>
                        <p class="mt-2 text-xs text-white/65 leading-relaxed">
                            Visibilité claire sur vos positions Google, vos budgets Google Ads / Meta Ads, vos demandes entrantes et l’usage de vos outils.
                        </p>
                    </div>
                    <div>
                        <span class="inline-flex size-9 rounded-xl bg-white/10 text-[#60a5fa] items-center justify-center text-xs font-bold mb-4">02</span>
                        <h4 class="text-base font-semibold">Optimisation continue</h4>
                        <p class="mt-2 text-xs text-white/65 leading-relaxed">
                            Ajustements réguliers des pages, campagnes et automatisations à partir des données réelles et des retours de vos équipes.
                        </p>
                    </div>
                    <div>
                        <span class="inline-flex size-9 rounded-xl bg-white/10 text-[#60a5fa] items-center justify-center text-xs font-bold mb-4">03</span>
                        <h4 class="text-base font-semibold">Propriété &amp; prise en main</h4>
                        <p class="mt-2 text-xs text-white/65 leading-relaxed">
                            Vous restez propriétaire à 100 % de votre site, de vos comptes publicitaires, de votre code et de vos données, documentation incluse.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
