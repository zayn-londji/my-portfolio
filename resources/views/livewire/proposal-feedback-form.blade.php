<div class="space-y-8 sm:space-y-10">
    {{-- OPTIONS & ORIENTATION BUDGÉTAIRE --}}
    @if ($proposal->show_budget && count($budgetOptions) > 0)
        <div>
            <div class="px-2 sm:px-1 mb-5">
                <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-[#2563eb]">
                    <span class="size-1.5 rounded-full bg-[#2563eb]"></span>
                    <span>Orientation budgétaire</span>
                </div>
                <h2 class="mt-2 text-xl sm:text-3xl font-semibold tracking-[-0.025em] text-[#0d1118]">
                    {{ $proposal->budget_title ?: 'Options & orientation budgétaire' }}
                </h2>
                @if (filled($proposal->budget_disclaimer))
                    <p class="mt-2 text-xs sm:text-sm text-[#0d1118]/65">
                        {{ $proposal->budget_disclaimer }}
                    </p>
                @endif
            </div>

            <div class="grid grid-cols-1 {{ count($budgetOptions) >= 3 ? 'md:grid-cols-3' : (count($budgetOptions) === 2 ? 'md:grid-cols-2' : '') }} gap-4 sm:gap-5">
                @foreach ($budgetOptions as $option)
                    @php
                        $optionName = (string) ($option['name'] ?? 'Option');
                        $isRecommended = filter_var($option['is_recommended'] ?? false, FILTER_VALIDATE_BOOLEAN);
                        $isSelected = $selectedBudgetOption === $optionName;
                        $features = \App\Models\Proposal::normalizeStringList($option['features'] ?? []);
                    @endphp
                    <button
                        type="button"
                        wire:click="selectBudgetOption(@js($optionName))"
                        class="text-left rounded-[26px] p-6 transition-all border cursor-pointer flex flex-col {{ $isSelected ? 'bg-[#0d1118] text-white border-[#2563eb] ring-2 ring-[#2563eb]/40 shadow-[0_18px_40px_rgba(13,17,24,0.16)]' : 'bg-white text-[#0d1118] border-[#0d1118]/8 hover:border-[#2563eb]/45 shadow-[0_8px_24px_rgba(13,17,24,0.04)]' }}"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            @if ($isRecommended)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $isSelected ? 'bg-[#2563eb] text-white' : 'bg-[#2563eb]/10 text-[#2563eb]' }}">
                                    Recommandée
                                </span>
                            @else
                                <span></span>
                            @endif
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold {{ $isSelected ? 'text-[#93c5fd]' : 'text-[#0d1118]/45' }}">
                                <span class="size-3.5 rounded-full border-2 flex items-center justify-center {{ $isSelected ? 'border-[#60a5fa] bg-[#60a5fa]' : 'border-current' }}">
                                    @if ($isSelected)
                                        <span class="size-1.5 rounded-full bg-[#0d1118]"></span>
                                    @endif
                                </span>
                                <span>{{ $isSelected ? 'Sélectionnée' : 'Choisir' }}</span>
                            </span>
                        </div>

                        <h3 class="mt-3 text-base sm:text-lg font-semibold leading-snug">
                            {{ $optionName }}
                        </h3>
                        @if (filled($option['tagline'] ?? null))
                            <p class="mt-1 text-xs {{ $isSelected ? 'text-white/70' : 'text-[#0d1118]/60' }}">
                                {{ $option['tagline'] }}
                            </p>
                        @endif

                        <div class="mt-4 text-lg sm:text-xl font-bold tracking-tight {{ $isSelected ? 'text-white' : 'text-[#0d1118]' }}">
                            {{ $proposal->formatAmount($option['price_xaf'] ?? null, $option['price_eur'] ?? null) }}
                        </div>

                        @if (count($features) > 0)
                            <ul class="mt-4 pt-4 border-t {{ $isSelected ? 'border-white/12' : 'border-[#0d1118]/8' }} space-y-2 flex-1">
                                @foreach ($features as $feature)
                                    <li class="flex items-start gap-2 text-xs {{ $isSelected ? 'text-white/85' : 'text-[#0d1118]/75' }}">
                                        <svg class="size-3.5 mt-0.5 shrink-0 {{ $isSelected ? 'text-[#60a5fa]' : 'text-[#2563eb]' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- QUESTIONS DE CADRAGE + VALIDATION WHATSAPP --}}
    <div class="rounded-[28px] sm:rounded-[34px] bg-white border border-[#0d1118]/8 p-6 sm:p-10 shadow-[0_14px_40px_rgba(13,17,24,0.05)]">
        @if ($submitted)
            <div class="text-center py-4 sm:py-6">
                <div class="mx-auto size-14 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <h2 class="mt-4 text-xl sm:text-2xl font-semibold tracking-[-0.025em] text-[#0d1118]">
                    Merci, vos réponses sont bien enregistrées !
                </h2>
                <p class="mt-2 text-xs sm:text-sm text-[#0d1118]/70 max-w-lg mx-auto leading-relaxed">
                    @if ($isPreview)
                        <span class="font-semibold text-[#2563eb]">Mode aperçu :</span> aucune donnée n’a été enregistrée en base. En conditions réelles, votre client passe directement sur WhatsApp avec le contexte pré-rempli.
                    @else
                        Cliquez ci-dessous pour poursuivre directement sur WhatsApp avec votre récapitulatif pré-rempli.
                    @endif
                </p>

                <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a
                        href="{{ $whatsappUrl }}"
                        class="group w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-sm font-semibold shadow-lg transition-colors"
                    >
                        <span>Continuer sur WhatsApp</span>
                        <x-icon-arrow direction="up-right" class="size-4" />
                    </a>

                    @if ($bookingUrl)
                        <a
                            href="{{ route('proposals.booking', ['slug' => $proposal->slug]) }}"
                            target="_blank"
                            rel="noopener"
                            class="w-full sm:w-auto inline-flex items-center justify-center min-h-[48px] px-5 py-3 rounded-full bg-[#f5f5e9] hover:bg-[#ececd9] text-[#0d1118] text-sm font-semibold transition-colors"
                        >
                            Réserver un appel
                        </a>
                    @endif
                </div>
            </div>
        @elseif ($proposal->show_questions && count($questions) > 0)
            <form wire:submit="submit" class="space-y-6">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-[#2563eb]">
                            <span class="size-1.5 rounded-full bg-[#2563eb]"></span>
                            <span>Prochaine étape</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5e9] border border-[#0d1118]/8 text-[11px] font-semibold text-[#0d1118]/65">
                            {{ $answeredCount }} / {{ count($questions) }} répondu(es)
                        </span>
                    </div>
                    <h2 class="mt-2 text-xl sm:text-3xl font-semibold tracking-[-0.025em] text-[#0d1118]">
                        {{ $proposal->questions_title ?: 'Quelques vérifications avant de démarrer' }}
                    </h2>
                    <p class="mt-2 text-xs sm:text-sm text-[#0d1118]/65 leading-relaxed">
                        {{ $proposal->questions_intro ?: 'Répondez rapidement ci-dessous pour que je puisse vérifier les prérequis et vous proposer la suite exacte sur WhatsApp.' }}
                    </p>
                </div>

                <div class="space-y-4">
                    @foreach ($questions as $index => $q)
                        @php
                            $qId = $q['id'];
                            $currentStatus = $answers[$qId]['status'] ?? '';
                        @endphp
                        <div class="rounded-2xl bg-[#f5f5e9]/65 border border-[#0d1118]/8 p-4 sm:p-5">
                            <label class="block text-sm font-semibold text-[#0d1118] leading-snug">
                                <span class="text-[#2563eb] mr-1">{{ $index + 1 }}.</span>
                                {{ $q['question'] }}
                                @if ($q['required'])
                                    <span class="text-rose-600">*</span>
                                @endif
                            </label>
                            @if (filled($q['helper_text']))
                                <p class="mt-1 text-[11px] sm:text-xs text-[#0d1118]/55">
                                    {{ $q['helper_text'] }}
                                </p>
                            @endif

                            @if ($q['type'] === 'yes_no_unsure')
                                <div class="mt-3 grid grid-cols-3 gap-2">
                                    @foreach (['oui' => 'Oui', 'non' => 'Non', 'a_verifier' => 'À vérifier'] as $val => $label)
                                        <button
                                            type="button"
                                            wire:click="setAnswerStatus(@js($qId), @js($val))"
                                            class="min-h-[42px] px-3 rounded-xl text-xs font-semibold border transition-colors cursor-pointer {{ $currentStatus === $val ? ($val === 'oui' ? 'bg-emerald-600 text-white border-emerald-600' : ($val === 'non' ? 'bg-rose-600 text-white border-rose-600' : 'bg-[#0d1118] text-white border-[#0d1118]')) : 'bg-white text-[#0d1118]/80 border-[#0d1118]/12 hover:border-[#2563eb]/50' }}"
                                        >
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>
                                @error("answers.{$qId}.status")
                                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror

                                <input
                                    type="text"
                                    wire:model.defer="answers.{{ $qId }}.note"
                                    placeholder="Précision optionnelle…"
                                    class="mt-2.5 w-full rounded-xl bg-white border border-[#0d1118]/12 px-3.5 py-2.5 text-xs sm:text-sm text-[#0d1118] placeholder:text-[#0d1118]/35 focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/15"
                                >
                            @else
                                <textarea
                                    rows="2"
                                    wire:model.defer="answers.{{ $qId }}.text"
                                    placeholder="Votre réponse…"
                                    class="mt-3 w-full rounded-xl bg-white border border-[#0d1118]/12 px-3.5 py-2.5 text-xs sm:text-sm text-[#0d1118] placeholder:text-[#0d1118]/35 focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/15"
                                ></textarea>
                                @error("answers.{$qId}.text")
                                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="respondent-name" class="block text-xs font-semibold text-[#0d1118]/75 mb-1.5">
                            Votre nom
                        </label>
                        <input
                            id="respondent-name"
                            type="text"
                            wire:model.defer="respondentName"
                            class="w-full rounded-xl bg-[#f5f5e9]/60 border border-[#0d1118]/12 px-3.5 py-2.5 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white"
                        >
                    </div>
                    <div>
                        <label for="free-comment" class="block text-xs font-semibold text-[#0d1118]/75 mb-1.5">
                            Un détail à ajouter ? (optionnel)
                        </label>
                        <input
                            id="free-comment"
                            type="text"
                            wire:model.defer="freeComment"
                            placeholder="Délai souhaité, contrainte particulière…"
                            class="w-full rounded-xl bg-[#f5f5e9]/60 border border-[#0d1118]/12 px-3.5 py-2.5 text-sm text-[#0d1118] placeholder:text-[#0d1118]/35 focus:outline-none focus:border-[#2563eb] focus:bg-white"
                        >
                    </div>
                </div>

                @if ($selectedBudgetOption !== '' || ($proposal->allow_brick_selection && count($selectedBricks) > 0))
                    <div class="rounded-xl bg-[#2563eb]/8 border border-[#2563eb]/20 px-4 py-3 text-xs text-[#0d1118] space-y-1">
                        @if ($proposal->allow_brick_selection && count($selectedBricks) > 0)
                            <div>
                                <span class="font-semibold">Briques retenues :</span>
                                <span class="text-[#2563eb] font-medium">{{ implode(', ', $selectedBricks) }}</span>
                            </div>
                        @endif
                        @if ($selectedBudgetOption !== '')
                            <div>
                                <span class="font-semibold">Option sélectionnée :</span>
                                <span class="text-[#2563eb] font-semibold">{{ $selectedBudgetOption }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex flex-col sm:flex-row sm:items-center gap-3 pt-2">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="group w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] disabled:opacity-60 text-white text-sm font-semibold shadow-lg transition-colors cursor-pointer"
                    >
                        <span wire:loading.remove wire:target="submit">Envoyer mes réponses & continuer sur WhatsApp</span>
                        <span wire:loading wire:target="submit">Enregistrement…</span>
                        <x-icon-arrow direction="up-right" class="size-4" />
                    </button>

                    <a
                        href="{{ $whatsappUrl }}"
                        class="inline-flex items-center justify-center min-h-[46px] px-5 py-2.5 rounded-full bg-[#f5f5e9] hover:bg-[#ececd9] text-[#0d1118] text-xs sm:text-sm font-semibold transition-colors"
                    >
                        Écrire directement sur WhatsApp
                    </a>
                </div>
            </form>
        @else
            <div class="text-center py-3 sm:py-5">
                <h2 class="text-xl sm:text-2xl font-semibold tracking-[-0.025em] text-[#0d1118]">
                    Prêt à en discuter ou à valider la prochaine étape ?
                </h2>
                <p class="mt-2 text-xs sm:text-sm text-[#0d1118]/65 max-w-lg mx-auto">
                    @if ($selectedBudgetOption !== '')
                        Votre préférence ({{ $selectedBudgetOption }}) sera directement incluse dans le message WhatsApp.
                    @else
                        Écrivez-moi en un clic sur WhatsApp pour poser vos questions ou valider le lancement.
                    @endif
                </p>
                <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a
                        href="{{ $whatsappUrl }}"
                        class="group w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-sm font-semibold shadow-lg transition-colors"
                    >
                        <span>{{ filled($proposal->whatsapp_cta_label) ? $proposal->whatsapp_cta_label : 'Répondre sur WhatsApp' }}</span>
                        <x-icon-arrow direction="up-right" class="size-4" />
                    </a>
                    @if ($bookingUrl)
                        <a
                            href="{{ route('proposals.booking', ['slug' => $proposal->slug]) }}"
                            target="_blank"
                            rel="noopener"
                            class="w-full sm:w-auto inline-flex items-center justify-center min-h-[48px] px-5 py-3 rounded-full bg-[#f5f5e9] hover:bg-[#ececd9] text-[#0d1118] text-sm font-semibold transition-colors"
                        >
                            Réserver un appel
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
