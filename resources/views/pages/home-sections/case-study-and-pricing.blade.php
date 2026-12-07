{{-- ========================================================
     6. KORA EXACT 2-COL CASE STUDY BENTO + DARK PRICING/ENGAGEMENT SWITCHER
    ======================================================== --}}
@if ($featuredCase)
    <section id="case-study" class="relative bg-[#f5f5e9] py-16 sm:py-24 px-4 sm:px-6 lg:px-8">
        <div class="max-w-[1440px] mx-auto">
            {{-- Exact Kora Case Study Bento Outer Frame --}}
            <div data-reveal class="rounded-[36px] sm:rounded-[44px] bg-[#f7f7ed] border border-black/[0.06] p-4 sm:p-6 lg:p-8 shadow-xl">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                    {{-- LEFT BENTO COLUMN (6 cols) --}}
                    <div class="lg:col-span-6 flex flex-col gap-5 justify-between">
                        <div class="bg-white rounded-[30px] p-8 sm:p-11 border border-black/[0.05] shadow-xs flex-1 min-h-[430px] flex flex-col justify-between">
                            <div>
                                <span class="text-xs text-[#737373] font-medium">{{ $featuredCase->published_at?->format('d M Y') }}</span>
                                <h3 class="mt-4 text-2xl sm:text-3xl font-semibold text-[#242424] tracking-[-0.03em] leading-[1.2]">
                                    {{ $featuredCase->title }}
                                </h3>
                            </div>

                            <div class="mt-10 space-y-3.5 pt-6 border-t border-black/[0.06] text-xs sm:text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#f5f5e9] text-[#616161]">
                                        <span class="size-1.5 rounded-full bg-[#2563eb]"></span>Client
                                    </span>
                                    <span class="font-semibold text-[#242424]">{{ $featuredCase->client_name }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#f5f5e9] text-[#616161]">
                                        <span class="size-1.5 rounded-full bg-[#2563eb]"></span>Secteur
                                    </span>
                                    <span class="font-semibold text-[#242424]">{{ $featuredCase->industry }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#f5f5e9] text-[#616161]">
                                        <span class="size-1.5 rounded-full bg-[#2563eb]"></span>Format
                                    </span>
                                    <span class="font-semibold text-[#242424]">{{ $featuredCase->timeline }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Bottom 2 Metric Cards --}}
                        <div class="grid grid-cols-2 gap-5">
                            @foreach (array_slice($featuredCase->metrics ?? [], 0, 2) as $metric)
                                <div class="bg-white rounded-[26px] p-6 border border-black/[0.05] shadow-xs flex flex-col justify-between">
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-baseline">
                                            <span class="text-4xl sm:text-5xl font-semibold text-[#242424] tracking-tight">{{ $metric['value'] }}</span>
                                            <span class="text-2xl sm:text-3xl font-semibold text-[#2563eb] ml-0.5">{{ $metric['suffix'] ?? '' }}</span>
                                        </div>
                                        <span class="size-8 rounded-full bg-[#f5f5e9] text-[#2563eb] flex items-center justify-center">
                                            <x-icon-arrow direction="up-right" class="size-3.5" />
                                        </span>
                                    </div>
                                    <p class="mt-4 text-xs text-[#616161] leading-relaxed">{{ $metric['label'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- RIGHT BENTO COLUMN (6 cols) --}}
                    <div class="lg:col-span-6 flex flex-col gap-5">
                        {{-- Exact Kora Unified Top-Right White Card (Services Left + Mini Quote Right) --}}
                        <div class="bg-white rounded-[28px] p-6 sm:p-7 border border-black/[0.05] shadow-xs grid grid-cols-1 sm:grid-cols-2 gap-6 items-start">
                            <div>
                                <p class="text-[11px] font-medium text-[#737373] mb-3">Services déployés</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach (array_slice($featuredCase->deliverables ?? [], 0, 3) as $del)
                                        <span class="px-3 py-1 rounded-full bg-[#f5f5e9] text-[11px] font-medium text-[#242424]">{{ $del }}</span>
                                    @endforeach
                                    @if (count($featuredCase->deliverables ?? []) > 3)
                                        <span class="px-2.5 py-1 rounded-full bg-[#1c1c1c] text-[10px] font-bold text-white">+{{ count($featuredCase->deliverables) - 3 }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-col justify-between h-full">
                                <div>
                                    <div class="flex items-center gap-1 mb-2.5">
                                        @for ($s = 0; $s < 5; $s++)
                                            <span class="size-1.5 rounded-full bg-[#2563eb]"></span>
                                        @endfor
                                    </div>
                                    <p class="text-xs italic text-[#404040] leading-relaxed">
                                        « Un écosystème complet livré clé en main, pensé pour inspirer confiance dès la première visite. »
                                    </p>
                                </div>
                                <div class="mt-4 flex items-center gap-2">
                                    <span class="size-6 rounded-full bg-[#0d1118] text-white text-[9px] font-bold flex items-center justify-center">MF</span>
                                    <span class="text-[11px] font-semibold text-[#242424]">{{ $featuredCase->client_name }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Middle Real Mockup Showcase Card (Tall Kora Proportions) --}}
                        <div class="rounded-[28px] overflow-hidden relative flex-1 min-h-[340px] sm:min-h-[380px] bg-[#0d1118] group">
                            <img src="{{ asset($featuredCase->cover_image ?: 'images/mockups/marius-feudjio.png') }}" alt="{{ $featuredCase->client_name }}" class="w-full h-full object-cover object-top group-hover:scale-[1.03] transition-transform duration-700">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-black/10 pointer-events-none"></div>
                            <div class="absolute inset-0 flex items-center justify-center">
                                <span class="px-5 py-2 rounded-full bg-black/50 backdrop-blur-md border border-white/15 font-display text-lg sm:text-xl font-bold text-white tracking-tight">
                                    * {{ $featuredCase->client_name }}
                                </span>
                            </div>
                        </div>

                        {{-- Bottom Full-Width Accent Pill CTA --}}
                        <a href="{{ route('case-studies.show', $featuredCase) }}" class="inline-flex items-center justify-center gap-2 w-full py-4 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-sm font-semibold shadow-lg shadow-[#2563eb]/20 transition-all hover:scale-[1.01]">
                            <span>Voir l’étude de cas</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif

{{-- ========================================================
     7. KORA EXACT DARK INTERACTIVE ENGAGEMENT / PRICING SWITCHER
    ======================================================== --}}
<section id="accompagnement" class="relative bg-[#f5f5e9] py-16 sm:py-24 px-4 sm:px-6 lg:px-8"
         x-data="{
            selected: 'az',
            plans: {
                sprint: {
                    name: 'Audit & Sprint Stratégique',
                    prefix: 'Engagement ciblé',
                    price: '4 semaines',
                    desc: 'Un diagnostic approfondi de votre écosystème digital (SEO, conversion, outils ou IA) suivi d’un plan d’action priorisé et immédiatement activable.',
                    features: [
                        'Audit technique, SEO & positionnement',
                        'Feuille de route priorisée sur 90 jours',
                        'Sessions stratégiques hebdomadaires',
                        'Recommandations outils, IA & acquisition',
                        'Suivi post-sprint à 30 jours'
                    ],
                    cta: 'Démarrer un sprint'
                },
                az: {
                    name: 'Accompagnement A → Z',
                    prefix: 'Le plus demandé',
                    price: 'Clé en main',
                    desc: 'Prise en charge complète de votre projet : stratégie, branding, site web, Google Business Profile, SEO/SEA et contenus — vous vous concentrez sur votre cœur de métier.',
                    features: [
                        'Stratégie digitale & identité de marque',
                        'Site web haute performance (Laravel / WP)',
                        'SEO technique, éditorial & SEO local (GMB)',
                        'Lancement acquisition SEA & contenu',
                        'Pilotage mensuel & transfert d’autonomie'
                    ],
                    cta: 'Démarrer maintenant'
                },
                custom: {
                    name: 'Système Sur Mesure',
                    prefix: 'Sur devis',
                    price: 'Sur mesure',
                    desc: 'Conception d’un outil métier Laravel (ERP, portail interne), déploiement de workflows IA & MCP, ou production continue de vidéos Motion Design & IA.',
                    features: [
                        'Architecture & développement Laravel / Livewire',
                        'Connecteurs MCP & APIs sécurisées',
                        'Automatisations opérationnelles sur mesure',
                        'Production Motion Design & Vidéos IA',
                        'Formation interne & support dédié'
                    ],
                    cta: 'Demander un devis'
                }
            }
         }">
    <div class="max-w-[1440px] mx-auto">
        <div data-reveal class="relative rounded-[36px] sm:rounded-[44px] bg-[#1c1c1c] text-white px-7 sm:px-14 lg:px-16 py-14 sm:py-20 lg:py-24 shadow-2xl border border-white/[0.06] overflow-hidden">
            {{-- Top Row --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-12 border-b border-white/10">
                <h2 class="text-3xl sm:text-4xl lg:text-[2.85rem] font-semibold tracking-[-0.035em] leading-tight">
                    Des formats pour votre prochaine étape<span class="text-[#2563eb]">.</span>
                </h2>
                <div class="inline-flex items-center gap-3 text-xs text-white/80">
                    <div class="flex -space-x-2">
                        <span class="size-7 rounded-full bg-[#2563eb] border-2 border-[#1c1c1c] text-[10px] font-bold flex items-center justify-center">MF</span>
                        <span class="size-7 rounded-full bg-slate-600 border-2 border-[#1c1c1c] text-[10px] font-bold flex items-center justify-center">DG</span>
                        <span class="size-7 rounded-full bg-indigo-600 border-2 border-[#1c1c1c] text-[10px] font-bold flex items-center justify-center">OG</span>
                    </div>
                    <div class="flex items-center gap-1">
                        @for ($s = 0; $s < 5; $s++)
                            <span class="size-1.5 rounded-full bg-[#2563eb]"></span>
                        @endfor
                    </div>
                    <span>Organisations accompagnées</span>
                </div>
            </div>

            {{-- 2-Col Interactive Switcher (Exact Kora Grey Inactive / Crisp White Active Cards!) --}}
            <div class="mt-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-5 flex flex-col justify-between gap-8">
                    <div class="space-y-3.5">
                        <button type="button" @click="selected = 'sprint'"
                                :class="selected === 'sprint' ? 'bg-white text-[#1c1c1c] shadow-xl scale-[1.01]' : 'bg-[#c9c9c4] text-[#1c1c1c]/85 hover:bg-[#d8d8d3]'"
                                class="w-full text-left rounded-[20px] px-6 py-5 transition-all duration-300 flex items-center justify-between cursor-pointer">
                            <div>
                                <p class="text-sm font-semibold">Audit &amp; Sprint Stratégique</p>
                                <p class="text-xs text-[#525252] mt-0.5">Diagnostic &amp; feuille de route · 4 semaines</p>
                            </div>
                            <span :class="selected === 'sprint' ? 'bg-[#1c1c1c] border-[#1c1c1c] text-white' : 'border-black/25 bg-transparent'" class="size-5 rounded-full border-2 shrink-0 flex items-center justify-center text-[10px] font-bold">
                                <span x-show="selected === 'sprint'">✓</span>
                            </span>
                        </button>

                        <button type="button" @click="selected = 'az'"
                                :class="selected === 'az' ? 'bg-white text-[#1c1c1c] shadow-xl scale-[1.01]' : 'bg-[#c9c9c4] text-[#1c1c1c]/85 hover:bg-[#d8d8d3]'"
                                class="w-full text-left rounded-[20px] px-6 py-5 transition-all duration-300 flex items-center justify-between cursor-pointer">
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-semibold">Accompagnement A → Z</p>
                                    <span class="px-2 py-0.5 rounded-full bg-[#2563eb] text-white text-[9px] font-bold uppercase tracking-wider">Populaire</span>
                                </div>
                                <p class="text-xs text-[#525252] mt-0.5">Stratégie, marque, web &amp; acquisition</p>
                            </div>
                            <span :class="selected === 'az' ? 'bg-[#1c1c1c] border-[#1c1c1c] text-white' : 'border-black/25 bg-transparent'" class="size-5 rounded-full border-2 shrink-0 flex items-center justify-center text-[10px] font-bold">
                                <span x-show="selected === 'az'">✓</span>
                            </span>
                        </button>

                        <button type="button" @click="selected = 'custom'"
                                :class="selected === 'custom' ? 'bg-white text-[#1c1c1c] shadow-xl scale-[1.01]' : 'bg-[#c9c9c4] text-[#1c1c1c]/85 hover:bg-[#d8d8d3]'"
                                class="w-full text-left rounded-[20px] px-6 py-5 transition-all duration-300 flex items-center justify-between cursor-pointer">
                            <div>
                                <p class="text-sm font-semibold">Système Sur Mesure</p>
                                <p class="text-xs text-[#525252] mt-0.5">ERP Laravel, IA/MCP &amp; Motion Design</p>
                            </div>
                            <span :class="selected === 'custom' ? 'bg-[#1c1c1c] border-[#1c1c1c] text-white' : 'border-black/25 bg-transparent'" class="size-5 rounded-full border-2 shrink-0 flex items-center justify-center text-[10px] font-bold">
                                <span x-show="selected === 'custom'">✓</span>
                            </span>
                        </button>
                    </div>

                    {{-- Kora Bottom-Left Discovery Call Note + Avatar --}}
                    <div class="pt-6 border-t border-white/10">
                        <p class="text-xs text-white/75 leading-relaxed">
                            Chaque collaboration démarre par un échange découverte <span class="text-[#60a5fa] font-semibold">gratuit de 30 minutes</span>. Sans engagement.
                        </p>
                        <div class="mt-4 flex items-center gap-3">
                            <span class="size-9 rounded-full bg-[#2563eb] text-white text-xs font-bold flex items-center justify-center">ZL</span>
                            <div>
                                <p class="text-xs font-semibold text-white">Zayn LONDJI</p>
                                <p class="text-[11px] text-white/55">Stratège Digital &amp; Fondateur</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Dynamic Details Panel --}}
                <div class="lg:col-span-7 rounded-[28px] bg-white/[0.04] border border-white/10 p-8 sm:p-12">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-7 border-b border-white/10">
                        <div>
                            <p class="text-xs text-white/55" x-text="plans[selected].prefix"></p>
                            <p class="mt-1 text-3xl sm:text-5xl font-semibold text-white tracking-tight" x-text="plans[selected].price"></p>
                        </div>
                        <a href="{{ route('contact') }}" class="inline-flex items-center justify-center px-6 py-3.5 rounded-full bg-[#f5f5e9] hover:bg-[#2563eb] text-[#1c1c1c] hover:text-white text-xs sm:text-sm font-semibold transition-colors" x-text="plans[selected].cta"></a>
                    </div>

                    <p class="mt-6 text-sm text-white/75 leading-relaxed" x-text="plans[selected].desc"></p>

                    <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <template x-for="feat in plans[selected].features" :key="feat">
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-white/90">
                                <span class="size-5 rounded-full bg-white/10 text-[#60a5fa] flex items-center justify-center shrink-0 text-[10px] font-bold">✓</span>
                                <span x-text="feat"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
