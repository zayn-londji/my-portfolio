<div>
    @if ($proposal->show_roadmap && count($phases) > 0)
        <section class="py-8 sm:py-12 px-3 sm:px-5">
            <div class="max-w-[960px] mx-auto rounded-[28px] sm:rounded-[34px] bg-[#1c1c1c] text-white p-6 sm:p-10 shadow-[0_20px_50px_rgba(13,17,24,0.14)]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-[#60a5fa]">
                        <span class="size-1.5 rounded-full bg-[#60a5fa]"></span>
                        <span>Calendrier indicatif</span>
                    </div>
                    @if ($hasConditional)
                        <span class="px-3 py-1 rounded-full bg-[#2563eb]/20 text-[#93c5fd] border border-[#60a5fa]/25 text-[11px] font-semibold">
                            Planning ajusté selon vos options
                        </span>
                    @endif
                </div>

                <h2 class="mt-2 text-xl sm:text-3xl font-semibold tracking-[-0.025em] text-white">
                    {{ $proposal->roadmap_title ?: 'Feuille de route proposée' }}
                </h2>

                @if ($hasConditional)
                    <p class="mt-2 text-xs sm:text-sm text-white/65">
                        Planning ajusté automatiquement selon vos options sélectionnées ci-dessus.
                    </p>
                @endif

                <div class="mt-7 relative space-y-5 before:content-[''] before:absolute before:left-[15px] before:top-2 before:bottom-2 before:w-px before:bg-white/15">
                    @foreach ($phases as $index => $phase)
                        @php
                            $isConditional = (bool) ($phase['is_conditional'] ?? false);
                        @endphp
                        <div class="relative pl-11" wire:key="roadmap-phase-{{ md5(($phase['phase'] ?? '').($phase['title'] ?? '').($phase['linked_brick'] ?? '')) }}">
                            <span class="absolute left-0 top-1 inline-flex items-center justify-center size-8 rounded-full {{ $isConditional ? 'bg-[#60a5fa] text-[#0d1118]' : 'bg-[#2563eb] text-white' }} text-xs font-bold ring-4 ring-[#1c1c1c]">
                                {{ $index + 1 }}
                            </span>
                            <div class="rounded-2xl {{ $isConditional ? 'bg-[#2563eb]/12 border-[#60a5fa]/35' : 'bg-white/[0.05] border-white/10' }} border p-4 sm:p-5 transition-colors">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#93c5fd]">
                                            {{ $phase['phase'] ?? ('Phase '.($index + 1)) }}
                                        </span>
                                        @if ($isConditional)
                                            <span class="px-2 py-0.5 rounded-full bg-[#2563eb] text-white text-[10px] font-bold">
                                                Ajoutée par votre option
                                            </span>
                                        @endif
                                    </div>
                                    @if (filled($phase['duration'] ?? null))
                                        <span class="px-2.5 py-0.5 rounded-full bg-white/10 text-[11px] font-semibold text-white/80">
                                            {{ $phase['duration'] }}
                                        </span>
                                    @endif
                                </div>
                                <h3 class="mt-1.5 text-base sm:text-lg font-semibold text-white">
                                    {{ $phase['title'] ?? '' }}
                                </h3>
                                @if (filled($phase['description'] ?? null))
                                    <p class="mt-1.5 text-xs sm:text-sm leading-relaxed text-white/75">
                                        {{ $phase['description'] }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
