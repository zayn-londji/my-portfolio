{{-- ========================================================
     2. KORA STICKY STACKING COMPARISON (AVANT / APRÈS)
    ======================================================== --}}
@php
    $beforeItems = [
        'Multiplier les prestataires sans vision globale ni cohérence.',
        'Investir en visibilité sur un site qui ne convertit pas.',
        'Empiler des outils dispersés qui ralentissent vos équipes.',
        'Repartir de zéro à chaque nouvelle campagne ou projet.',
    ];

    $afterItems = [
        'Un interlocuteur unique qui relie stratégie, marque et tech.',
        'Un écosystème SEO, SEA et contenu calibré pour durer.',
        'Des outils métier et workflows IA taillés pour votre réalité.',
        'Une dynamique composée qui se renforce mois après mois.',
    ];
@endphp

<section data-kora-compare class="relative bg-[#f5f5e9] min-h-[210vh]">
    <div class="sticky top-0 h-screen w-full flex flex-col justify-center items-center px-4 sm:px-6 overflow-hidden">
        <div data-reveal class="text-center mb-8 sm:mb-10 max-w-[680px]">
            <h2 class="text-3xl sm:text-4xl lg:text-[2.85rem] font-semibold tracking-[-0.035em] text-[#242424] leading-tight">
                Ce qui change
                <span class="text-[#737373] font-normal">quand on travaille ensemble.</span>
            </h2>
        </div>

        <div class="relative w-full max-w-[470px] sm:max-w-[500px] h-[450px] sm:h-[470px]">
            {{-- CARD 1: AVANT --}}
            <div data-compare-before class="absolute inset-0 rounded-[36px] sm:rounded-[40px] bg-white p-7 sm:p-9 border border-black/[0.06] shadow-sm flex flex-col justify-between will-change-transform">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold tracking-wider uppercase text-[#737373]">Avant</span>
                        <span class="font-display text-sm font-extrabold text-[#242424]/40">ZL.</span>
                    </div>

                    <h3 class="mt-5 text-[22px] sm:text-2xl font-semibold text-[#242424] tracking-[-0.025em] leading-snug">
                        Avancer à l’intuition avec des pièces dispersées.
                    </h3>

                    <div class="mt-6 flex flex-col divide-y divide-black/[0.06]">
                        @foreach ($beforeItems as $item)
                            <div class="flex items-center gap-3.5 py-3.5 first:pt-0 last:pb-0">
                                <span class="size-5.5 rounded-full bg-[#242424] text-white flex items-center justify-center shrink-0 text-[11px] font-bold">✕</span>
                                <span class="text-[14px] text-[#404040] leading-snug">{{ $item }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- CARD 2: APRÈS (Slides up & stacks cleanly on scroll) --}}
            <div data-compare-after style="transform: translate3d(0, 115%, 0)" class="absolute inset-0 rounded-[36px] sm:rounded-[40px] bg-[#2563eb] text-white p-7 sm:p-9 shadow-2xl flex flex-col justify-between z-10 will-change-transform">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold tracking-wider uppercase text-white/85">Après</span>
                        <span class="font-display text-sm font-extrabold text-white">ZL.</span>
                    </div>

                    <h3 class="mt-5 text-[22px] sm:text-2xl font-semibold text-white tracking-[-0.025em] leading-snug">
                        Piloter un système clair qui produit des résultats.
                    </h3>

                    <div class="mt-6 flex flex-col divide-y divide-white/15">
                        @foreach ($afterItems as $item)
                            <div class="flex items-center gap-3.5 py-3.5 first:pt-0 last:pb-0">
                                <span class="size-5.5 rounded-full bg-white text-[#2563eb] flex items-center justify-center shrink-0 text-[11px] font-bold">✓</span>
                                <span class="text-[14px] text-white/95 leading-snug">{{ $item }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
