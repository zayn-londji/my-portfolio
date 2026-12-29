{{-- ========================================================
     2. KORA STICKY STACKING COMPARISON (AVANT / APRÈS)
    ======================================================== --}}
@php
    $beforeItems = [
        'Vos futurs clients cherchent vos services sur Google et trouvent vos concurrents.',
        'Vos campagnes publicitaires manquent de ciblage, de suivi ou de retour mesurable.',
        'Votre site présente mal votre valeur et déclenche trop peu de prises de contact.',
        'Vos équipes suivent encore clients, chantiers ou relances entre Excel, WhatsApp et notes dispersées.',
    ];

    $afterItems = [
        'Une visibilité durable sur Google (SEO) et des campagnes Google Ads & Meta Ads pilotées au résultat.',
        'Un site web professionnel et rassurant, conçu pour transformer vos visiteurs en demandes qualifiées.',
        'Des outils métier sur mesure (ERP, CRM, espaces clients) et des tâches répétitives automatisées.',
        'Des tableaux de bord lisibles pour suivre vos budgets, vos leads et votre activité en un coup d’œil.',
    ];
@endphp

<section data-kora-compare class="relative bg-[#f5f5e9] min-h-[210vh]">
    <div class="sticky top-0 h-[100dvh] sm:h-screen w-full flex flex-col justify-center items-center px-2.5 sm:px-6 py-4 overflow-hidden">
        <div data-reveal class="text-center mb-5 sm:mb-10 max-w-[680px]">
            <h2 class="text-2xl sm:text-4xl lg:text-[2.85rem] font-semibold tracking-[-0.035em] text-[#242424] leading-tight">
                Ce qui change
                <span class="text-[#737373] font-normal">quand votre digital devient un vrai levier.</span>
            </h2>
        </div>

        <div class="relative grid w-full max-w-[500px]">
            {{-- CARD 1: AVANT --}}
            <div data-compare-before class="col-start-1 row-start-1 rounded-[28px] sm:rounded-[40px] bg-white p-5 sm:p-9 border border-black/[0.06] shadow-sm flex flex-col justify-between will-change-transform">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold tracking-wider uppercase text-[#737373]">Avant</span>
                        <span class="font-display text-sm font-extrabold text-[#242424]/40">ZL.</span>
                    </div>

                    <h3 class="mt-3.5 sm:mt-5 text-[19px] sm:text-2xl font-semibold text-[#242424] tracking-[-0.025em] leading-snug">
                        Une présence en ligne qui coûte du temps sans générer de résultats réguliers.
                    </h3>

                    <div class="mt-4 sm:mt-6 flex flex-col divide-y divide-black/[0.06]">
                        @foreach ($beforeItems as $item)
                            <div class="flex items-center gap-3 sm:gap-3.5 py-2.5 sm:py-3.5 first:pt-0 last:pb-0">
                                <span class="size-5.5 rounded-full bg-[#242424] text-white flex items-center justify-center shrink-0 text-[11px] font-bold">✕</span>
                                <span class="text-[13.5px] sm:text-[14px] text-[#404040] leading-snug">{{ $item }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- CARD 2: APRÈS (Slides up & stacks cleanly on scroll) --}}
            <div data-compare-after style="transform: translate3d(0, 115%, 0)" class="col-start-1 row-start-1 rounded-[28px] sm:rounded-[40px] bg-[#2563eb] text-white p-5 sm:p-9 shadow-2xl flex flex-col justify-between z-10 will-change-transform">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold tracking-wider uppercase text-white/85">Après</span>
                        <span class="font-display text-sm font-extrabold text-white">ZL.</span>
                    </div>

                    <h3 class="mt-3.5 sm:mt-5 text-[19px] sm:text-2xl font-semibold text-white tracking-[-0.025em] leading-snug">
                        Un dispositif cohérent, pensé pour acquérir des clients et fluidifier vos opérations.
                    </h3>

                    <div class="mt-4 sm:mt-6 flex flex-col divide-y divide-white/15">
                        @foreach ($afterItems as $item)
                            <div class="flex items-center gap-3 sm:gap-3.5 py-2.5 sm:py-3.5 first:pt-0 last:pb-0">
                                <span class="size-5.5 rounded-full bg-white text-[#2563eb] flex items-center justify-center shrink-0 text-[11px] font-bold">✓</span>
                                <span class="text-[13.5px] sm:text-[14px] text-white/95 leading-snug">{{ $item }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
