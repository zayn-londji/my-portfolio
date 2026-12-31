<div>
    @if (count($bricks) > 0)
        <section id="plan-action" class="py-8 sm:py-12 px-3 sm:px-5 scroll-mt-20">
            <div class="max-w-[960px] mx-auto">
                <div class="px-2 sm:px-1 mb-6">
                    <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-[#2563eb]">
                        <span class="size-1.5 rounded-full bg-[#2563eb]"></span>
                        <span>Plan d’action modulaire</span>
                    </div>
                    <h2 class="mt-2 text-xl sm:text-3xl font-semibold tracking-[-0.025em] text-[#0d1118]">
                        Les briques recommandées pour votre projet
                    </h2>
                    <p class="mt-2 text-xs sm:text-sm text-[#0d1118]/65">
                        @if ($interactive)
                            Le socle est inclus par défaut. Ajoutez ou retirez librement les options ci-dessous pour ajuster votre périmètre.
                        @else
                            Chaque brique a un rôle précis et peut être déployée progressivement selon votre priorité.
                        @endif
                    </p>
                </div>

                <div class="space-y-4 sm:space-y-5">
                    @foreach ($bricks as $index => $brick)
                        @php
                            $deliverables = \App\Models\Proposal::normalizeStringList($brick['deliverables'] ?? []);
                            $isOptional = filter_var($brick['is_optional'] ?? false, FILTER_VALIDATE_BOOLEAN);
                            $isSelected = in_array($index, $selectedIndexes, true);
                            $hasPrice = (is_numeric($brick['price_xaf'] ?? null) && (float) $brick['price_xaf'] > 0)
                                || (is_numeric($brick['price_eur'] ?? null) && (float) $brick['price_eur'] > 0);
                        @endphp
                        <article class="rounded-[28px] bg-white border p-6 sm:p-8 shadow-[0_10px_30px_rgba(13,17,24,0.04)] transition-all {{ $interactive && $isOptional && ! $isSelected ? 'opacity-65 border-[#0d1118]/8' : ($interactive && $isOptional && $isSelected ? 'border-[#2563eb]/45 ring-1 ring-[#2563eb]/15' : 'border-[#0d1118]/7') }}">
                            <div class="flex flex-wrap items-center justify-between gap-2.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center justify-center size-7 rounded-full bg-[#0d1118] text-white text-xs font-bold">
                                        {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                                    </span>
                                    @if (filled($brick['badge_label'] ?? null))
                                        <span class="px-3 py-1 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-[11px] font-bold">
                                            {{ $brick['badge_label'] }}
                                        </span>
                                    @endif
                                    @if ($interactive)
                                        @if ($isOptional)
                                            <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 text-[11px] font-bold">
                                                Optionnelle
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">
                                                Socle inclus
                                            </span>
                                        @endif
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2.5">
                                    @if (filled($brick['typical_duration'] ?? null))
                                        <span class="text-[11px] font-semibold text-[#0d1118]/55">
                                            Délai : {{ $brick['typical_duration'] }}
                                        </span>
                                    @endif
                                    @if ($interactive && $hasPrice)
                                        <span class="text-[11px] font-bold text-[#0d1118]">
                                            {{ $proposal->formatAmount($brick['price_xaf'] ?? null, $brick['price_eur'] ?? null) }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <h3 class="text-lg sm:text-xl font-semibold tracking-[-0.02em] text-[#0d1118]">
                                    {{ $brick['title'] ?? 'Brique d’offre' }}
                                </h3>

                                @if ($interactive && $isOptional)
                                    <button
                                        type="button"
                                        wire:click="toggleBrick({{ $index }})"
                                        class="inline-flex items-center justify-center gap-2 min-h-[40px] px-4 rounded-full text-xs font-semibold transition-colors shrink-0 cursor-pointer {{ $isSelected ? 'bg-[#2563eb] hover:bg-[#1d4ed8] text-white shadow-sm' : 'bg-[#f5f5e9] hover:bg-[#e8e8d4] text-[#0d1118] border border-[#0d1118]/12' }}"
                                    >
                                        @if ($isSelected)
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                            <span>Option retenue</span>
                                        @else
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                            <span>Ajouter cette option</span>
                                        @endif
                                    </button>
                                @endif
                            </div>

                            <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-[#0d1118]/45 mb-2">
                                        Pourquoi c’est important
                                    </h4>
                                    <p class="text-xs sm:text-sm leading-relaxed text-[#0d1118]/80">
                                        {{ $brick['why_it_matters'] ?? '' }}
                                    </p>
                                </div>

                                @if (count($deliverables) > 0)
                                    <div>
                                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-[#0d1118]/45 mb-2">
                                            Ce qui sera mis en place
                                        </h4>
                                        <ul class="space-y-2">
                                            @foreach ($deliverables as $deliverable)
                                                <li class="flex items-start gap-2 text-xs sm:text-sm text-[#0d1118]/80">
                                                    <svg class="size-4 text-[#2563eb] mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                                    <span>{{ $deliverable }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>

                            @if (filled($brick['client_impact'] ?? null))
                                <div class="mt-5 rounded-2xl bg-[#f5f5e9] border border-[#0d1118]/6 px-4 py-3.5">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-[#2563eb] mb-1">
                                        Ce que ça change concrètement
                                    </div>
                                    <p class="text-xs sm:text-sm font-medium text-[#0d1118] leading-relaxed">
                                        {{ $brick['client_impact'] }}
                                    </p>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                @if ($interactive)
                    <div class="mt-5 rounded-[24px] bg-[#0d1118] text-white px-5 py-4 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-[0_14px_34px_rgba(13,17,24,0.14)]">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#93c5fd]">
                                Votre sélection actuelle
                            </div>
                            <div class="mt-0.5 text-sm sm:text-base font-semibold text-white">
                                {{ $summary['count'] }} brique(s) retenue(s)
                                @if ($summary['mode'] === 'options_only')
                                    <span class="text-[#93c5fd] font-medium">
                                        · + {{ $proposal->formatAmount($summary['optional_xaf'], $summary['optional_eur']) }} d’option(s) ajoutée(s)
                                    </span>
                                @elseif ($summary['mode'] === 'cumulative')
                                    <span class="text-white/70 font-normal">
                                        · Repère cumulé : {{ $proposal->formatAmount($summary['total_xaf'], $summary['total_eur']) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <a
                            href="#cadrage"
                            class="group inline-flex items-center justify-center gap-1.5 min-h-[42px] px-5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs sm:text-sm font-semibold shrink-0 transition-colors"
                        >
                            <span>Valider & continuer</span>
                            <x-icon-arrow direction="right" class="size-3.5" />
                        </a>
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
