{{-- ========================================================
     6. KORA EXACT 2-COL CASE STUDY BENTO + DARK PRICING/ENGAGEMENT SWITCHER
    ======================================================== --}}
@php
    $site = $site ?? \App\Models\SiteSetting::allKeyed();
    $showCaseStudies = filter_var($site['home_show_case_studies'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $showPricing = filter_var($site['home_show_pricing'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $extraHomeCases = $homeCaseStudies ?? collect();
@endphp
@if ($showCaseStudies && $featuredCase)
    <section id="case-study" class="relative bg-[#f5f5e9] py-16 sm:py-24 px-2.5 sm:px-6 lg:px-8">
        <div class="max-w-[1440px] mx-auto">
            {{-- Exact Kora Case Study Bento Outer Frame --}}
            <div data-reveal class="rounded-[28px] sm:rounded-[44px] bg-[#f7f7ed] border border-black/[0.06] p-2.5 sm:p-6 lg:p-8 shadow-xl">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                    {{-- LEFT BENTO COLUMN (6 cols) --}}
                    <div class="lg:col-span-6 flex flex-col gap-5 justify-between">
                        <div class="bg-white rounded-[22px] sm:rounded-[30px] p-5 sm:p-11 border border-black/[0.05] shadow-xs flex-1 min-h-0 sm:min-h-[430px] flex flex-col justify-between">
                            <div>
                                <span class="text-xs text-[#737373] font-medium">{{ $featuredCase->published_at?->format('d M Y') }}</span>
                                <h3 class="mt-4 text-2xl sm:text-3xl font-semibold text-[#242424] tracking-[-0.03em] leading-[1.2]">
                                    {{ $featuredCase->title }}
                                </h3>

                                <div class="mt-8 flex items-center gap-4 rounded-[22px] border border-[#2563eb]/10 bg-[#f5f5e9] p-4 sm:p-5">
                                    <span class="inline-flex size-14 shrink-0 items-center justify-center rounded-2xl bg-white font-display text-3xl font-bold tracking-tight text-[#2563eb] shadow-xs">
                                        {{ count($featuredCase->deliverables ?? []) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-[#242424]">Leviers coordonnés</p>
                                        <p class="mt-1 text-xs leading-relaxed text-[#616161]">Du site web à l’automatisation, une acquisition suivie de bout en bout.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-10 space-y-3.5 pt-6 border-t border-black/[0.06] text-xs sm:text-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#f5f5e9] text-[#616161] shrink-0">
                                        <span class="size-1.5 rounded-full bg-[#2563eb]"></span>Client
                                    </span>
                                    <span class="font-semibold text-[#242424] text-right">{{ $featuredCase->client_name }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#f5f5e9] text-[#616161] shrink-0">
                                        <span class="size-1.5 rounded-full bg-[#2563eb]"></span>Secteur
                                    </span>
                                    <span class="font-semibold text-[#242424] text-right">{{ $featuredCase->industry }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#f5f5e9] text-[#616161] shrink-0">
                                        <span class="size-1.5 rounded-full bg-[#2563eb]"></span>Format
                                    </span>
                                    <span class="font-semibold text-[#242424] text-right">{{ $featuredCase->timeline }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Bottom 2 Metric Cards --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-5">
                            @foreach (array_slice($featuredCase->metrics ?? [], 0, 2) as $metric)
                                <div class="bg-white rounded-[22px] sm:rounded-[26px] p-5 sm:p-6 border border-black/[0.05] shadow-xs flex flex-col justify-between">
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-baseline">
                                            <span class="text-4xl sm:text-5xl font-semibold text-[#242424] tracking-tight">{{ $metric['value'] }}</span>
                                            <span class="text-2xl sm:text-3xl font-semibold text-[#2563eb] ml-0.5">{{ $metric['suffix'] ?? '' }}</span>
                                        </div>
                                        <span class="size-8 rounded-full bg-[#f5f5e9] text-[#2563eb] flex items-center justify-center">
                                            <x-icon-arrow direction="up-right" class="size-3.5" />
                                        </span>
                                    </div>
                                    @php
                                        $metricQuery = str_contains($metric['label'], '«') ? \Illuminate\Support\Str::between($metric['label'], '«', '»') : null;
                                    @endphp
                                    @if ($metricQuery)
                                        <div class="mt-4">
                                            <p class="text-xs sm:text-sm font-medium text-[#525252]">Position Google sur</p>
                                            <p class="mt-2 rounded-xl bg-[#eff4ff] px-3 py-2 text-sm sm:text-base font-semibold leading-snug text-[#1d4ed8]">« {{ $metricQuery }} »</p>
                                        </div>
                                    @else
                                        <p class="mt-4 text-sm text-[#525252] leading-relaxed">{{ $metric['label'] }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- RIGHT BENTO COLUMN (6 cols) --}}
                    <div class="lg:col-span-6 flex flex-col gap-5">
                        {{-- Services deployed and a concrete summary of the OGTI work --}}
                        <div class="bg-white rounded-[22px] sm:rounded-[28px] p-5 sm:p-7 border border-black/[0.05] shadow-xs grid grid-cols-1 sm:grid-cols-2 gap-6 items-start">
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

                            <div class="rounded-[20px] bg-[#f5f5e9] p-4 sm:p-5">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-[#2563eb]">Le travail réalisé</p>
                                <p class="mt-2.5 text-sm font-medium leading-relaxed text-[#303030]">
                                    {{ \Illuminate\Support\Str::limit($featuredCase->summary, 185) }}
                                </p>
                            </div>
                        </div>

                        {{-- Middle Real Mockup Showcase Card (Tall Kora Proportions) --}}
                        <div class="rounded-[28px] overflow-hidden relative flex-1 min-h-[340px] sm:min-h-[380px] bg-[#0d1118] group">
                            @php $featuredImgDims = app(\App\Services\SeoService::class)->imageDimensions($featuredCase->cover_image ?: 'images/mockups/marius-feudjio.webp'); @endphp
                            <img src="{{ asset($featuredCase->cover_image ?: 'images/mockups/marius-feudjio.webp') }}" alt="{{ $featuredCase->client_name }}" @if(!empty($featuredImgDims['width'])) width="{{ $featuredImgDims['width'] }}" height="{{ $featuredImgDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full h-full object-cover object-top group-hover:scale-[1.03] transition-transform duration-700">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-black/10 pointer-events-none"></div>
                            <div class="absolute inset-0 flex items-center justify-center">
                                <span class="px-5 py-2 rounded-full bg-black/50 backdrop-blur-md border border-white/15 font-display text-lg sm:text-xl font-bold text-white tracking-tight">
                                    * {{ $featuredCase->client_name }}
                                </span>
                            </div>
                        </div>

                        {{-- Bottom Full-Width Accent Pill CTA --}}
                        <div class="flex flex-col sm:flex-row items-center gap-3">
                            <a href="{{ route('case-studies.show', $featuredCase) }}" class="inline-flex items-center justify-center gap-2 flex-1 w-full py-4 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-sm font-semibold shadow-lg shadow-[#2563eb]/20 transition-all hover:scale-[1.01]">
                                <span>Voir l’étude de cas</span>
                            </a>
                            <a href="{{ route('case-studies.index') }}" class="group inline-flex items-center justify-center gap-1.5 px-6 py-4 rounded-full bg-white hover:bg-[#1c1c1c] text-[#242424] hover:text-white border border-black/[0.06] text-xs sm:text-sm font-semibold transition-colors whitespace-nowrap w-full sm:w-auto">
                                <span>Voir toutes les réalisations</span>
                                <x-icon-arrow direction="right" class="size-3.5" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            @if ($extraHomeCases->isNotEmpty())
                <div class="mt-14 sm:mt-18">
                    <div data-reveal class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Sélection</span>
                            <h3 class="mt-2 text-2xl sm:text-4xl font-semibold tracking-[-0.03em] text-[#242424]">
                                Autres réalisations sélectionnées<span class="text-[#2563eb]">.</span>
                            </h3>
                        </div>
                        <a href="{{ route('case-studies.index') }}" class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-[#242424] hover:text-[#2563eb] transition-colors shrink-0">
                            <span>Tout explorer</span>
                            <x-icon-arrow direction="right" class="size-3.5" />
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8">
                        @foreach ($extraHomeCases as $cs)
                            <a href="{{ route('case-studies.show', $cs) }}" data-reveal class="group rounded-[26px] sm:rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-2.5 sm:p-4 flex flex-col gap-3.5 shadow-sm hover:shadow-xl transition-all duration-300">
                                <div class="relative rounded-[22px] sm:rounded-[26px] overflow-hidden h-[230px] sm:h-[270px] bg-[#0d1118]">
                                    @php $csImgDims = app(\App\Services\SeoService::class)->imageDimensions($cs->cover_image ?: 'images/mockups/drilcon-group.webp'); @endphp
                                    <img src="{{ asset($cs->cover_image ?: 'images/mockups/drilcon-group.webp') }}" alt="{{ $cs->client_name }}" @if(!empty($csImgDims['width'])) width="{{ $csImgDims['width'] }}" height="{{ $csImgDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full h-full object-cover object-top group-hover:scale-[1.04] transition-transform duration-700">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-transparent to-black/15 pointer-events-none"></div>
                                    <div class="absolute top-3.5 left-3.5 right-3.5 flex items-center justify-between gap-2">
                                        <span class="px-3 py-1 rounded-full bg-black/60 backdrop-blur-md border border-white/15 text-[11px] font-semibold text-white">{{ $cs->category }}</span>
                                        <span class="px-3 py-1 rounded-full bg-white/92 text-[11px] font-semibold text-[#242424]">{{ $cs->client_name }}</span>
                                    </div>
                                </div>

                                <div class="rounded-[20px] sm:rounded-[26px] bg-white border border-black/[0.04] p-5 sm:p-7 flex-1 flex flex-col justify-between">
                                    <div>
                                        <h4 class="text-lg sm:text-xl font-semibold text-[#242424] group-hover:text-[#2563eb] transition-colors leading-snug tracking-[-0.02em]">
                                            {{ $cs->title }}
                                        </h4>
                                        <p class="mt-2.5 text-sm text-[#616161] leading-relaxed line-clamp-2">
                                            {{ $cs->summary }}
                                        </p>
                                    </div>

                                    <div class="mt-6 pt-4 border-t border-black/[0.05] flex items-center justify-between gap-4">
                                        @if (!empty($cs->metrics[0]))
                                            <p class="text-xs text-[#616161]">
                                                <strong class="text-base font-semibold text-[#242424]">{{ $cs->metrics[0]['value'] }}<span class="text-[#2563eb]">{{ $cs->metrics[0]['suffix'] ?? '' }}</span></strong>
                                                <span class="ml-1.5">{{ \Illuminate\Support\Str::limit($cs->metrics[0]['label'], 36) }}</span>
                                            </p>
                                        @else
                                            <span class="text-xs text-[#737373]">{{ $cs->industry }}</span>
                                        @endif
                                        <span class="size-9 rounded-full bg-[#f5f5e9] group-hover:bg-[#2563eb] group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                            <x-icon-arrow direction="up-right" class="size-3.5" />
                                        </span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endif

{{-- ========================================================
     7. KORA EXACT DARK INTERACTIVE ENGAGEMENT / PRICING SWITCHER
    ======================================================== --}}
@if ($showPricing)
<section id="accompagnement" class="relative bg-[#f5f5e9] py-16 sm:py-24 px-2.5 sm:px-6 lg:px-8"
         x-data="{
            selected: 'az',
            plans: {
                sprint: {
                    name: 'Audit & plan d’action',
                    prefix: 'Mission ciblée',
                    price: '4 semaines',
                    desc: 'Idéal pour faire le point sur votre site, votre référencement, vos campagnes publicitaires ou vos outils internes, et repartir avec un plan d’action priorisé.',
                    features: [
                        'Audit complet (site, SEO, Google/Meta Ads ou processus)',
                        'Identification des blocages et opportunités rapides',
                        'Feuille de route priorisée sur 90 jours',
                        'Recommandations d’outils et budget réaliste',
                        'Points d’étape hebdomadaires et restitution complète'
                    ],
                    cta: 'Réserver un diagnostic',
                    sujet: 'Accompagnement complet'
                },
                az: {
                    name: 'Accompagnement croissance',
                    prefix: 'Le plus demandé',
                    price: 'Clé en main',
                    desc: 'Un accompagnement coordonné de A à Z pour clarifier votre offre, concevoir ou refondre votre site web, développer votre SEO et lancer des campagnes Google Ads & Meta Ads rentables.',
                    features: [
                        'Positionnement, structure d’offre et copywriting',
                        'Création ou refonte de site web orienté conversion',
                        'Référencement naturel (SEO) & Google Business Profile',
                        'Lancement & pilotage Google Ads / Meta Ads',
                        'Tracking des conversions, tableaux de bord & formation'
                    ],
                    cta: 'Démarrer un accompagnement',
                    sujet: 'Accompagnement complet'
                },
                custom: {
                    name: 'Systèmes, ERP & Sur mesure',
                    prefix: 'Sur devis',
                    price: 'Sur mesure',
                    desc: 'Pour structurer votre organisation : développement d’ERP/CRM métier Laravel, plateformes web sur mesure, connexion d’outils et automatisations IA.',
                    features: [
                        'ERP / CRM interne sur mesure (Laravel)',
                        'Plateforme web ou espace client dédié',
                        'Connexion de vos outils (Zoho CRM, WhatsApp, APIs)',
                        'Automatisation des tâches répétitives & IA',
                        'Tableaux de bord décisionnels, documentation & formation équipes'
                    ],
                    cta: 'Discuter de mon projet',
                    sujet: 'ERP & Outil métier Laravel'
                }
            }
         }">
    <div class="max-w-[1440px] mx-auto">
        <div data-reveal class="relative rounded-[28px] sm:rounded-[44px] bg-[#1c1c1c] text-white px-4 sm:px-12 lg:px-16 py-10 sm:py-20 lg:py-24 shadow-2xl border border-white/[0.06] overflow-hidden">
            {{-- Top Row --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-12 border-b border-white/10">
                <h2 class="text-3xl sm:text-4xl lg:text-[2.85rem] font-semibold tracking-[-0.035em] leading-tight">
                    Des formats pour votre prochaine étape<span class="text-[#2563eb]">.</span>
                </h2>
                <div class="inline-flex items-center gap-3 text-xs text-white/80">
                    <div class="flex -space-x-2">
                    <img src="{{ asset('images/people/marius-feudjio-headshot.webp') }}" alt="" width="591" height="531" loading="lazy" decoding="async" class="size-7 rounded-full border-2 border-[#1c1c1c] object-cover object-top">
                        <img src="{{ asset('images/people/arole-fogue.webp') }}" alt="" width="600" height="600" loading="lazy" decoding="async" class="size-7 rounded-full border-2 border-[#1c1c1c] object-cover object-top">
                        <span class="size-7 rounded-full border-2 border-[#1c1c1c] bg-[#2563eb] text-white text-[10px] font-bold flex items-center justify-center" aria-hidden="true">ZG</span>
                    </div>
                    <span>Des dirigeants accompagnés</span>
                </div>
            </div>

            {{-- 2-Col Interactive Switcher (Exact Kora Grey Inactive / Crisp White Active Cards!) --}}
            <div class="mt-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-5 flex flex-col justify-between gap-8">
                    <div class="space-y-3.5">
                        <button type="button" @click="selected = 'sprint'"
                                :class="selected === 'sprint' ? 'bg-white text-[#1c1c1c] shadow-xl scale-[1.01]' : 'bg-[#c9c9c4] text-[#1c1c1c]/85 hover:bg-[#d8d8d3]'"
                                class="w-full text-left rounded-[20px] px-4 sm:px-6 py-4 sm:py-5 transition-all duration-300 flex items-center justify-between cursor-pointer">
                            <div>
                                    <p class="text-sm font-semibold">Audit &amp; plan d’action</p>
                                <p class="text-xs text-[#525252] mt-0.5">Diagnostic, priorités &amp; feuille de route · 4 semaines</p>
                            </div>
                            <span :class="selected === 'sprint' ? 'bg-[#1c1c1c] border-[#1c1c1c] text-white' : 'border-black/25 bg-transparent'" class="size-5 rounded-full border-2 shrink-0 flex items-center justify-center text-[10px] font-bold">
                                <span x-show="selected === 'sprint'">✓</span>
                            </span>
                        </button>

                        <button type="button" @click="selected = 'az'"
                                :class="selected === 'az' ? 'bg-white text-[#1c1c1c] shadow-xl scale-[1.01]' : 'bg-[#c9c9c4] text-[#1c1c1c]/85 hover:bg-[#d8d8d3]'"
                                class="w-full text-left rounded-[20px] px-4 sm:px-6 py-4 sm:py-5 transition-all duration-300 flex items-center justify-between cursor-pointer">
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-semibold">Accompagnement croissance</p>
                                    <span class="px-2 py-0.5 rounded-full bg-[#2563eb] text-white text-[9px] font-bold uppercase tracking-wider">Populaire</span>
                                </div>
                                <p class="text-xs text-[#525252] mt-0.5">Offre, site web, SEO, Google Ads &amp; Meta Ads</p>
                            </div>
                            <span :class="selected === 'az' ? 'bg-[#1c1c1c] border-[#1c1c1c] text-white' : 'border-black/25 bg-transparent'" class="size-5 rounded-full border-2 shrink-0 flex items-center justify-center text-[10px] font-bold">
                                <span x-show="selected === 'az'">✓</span>
                            </span>
                        </button>

                        <button type="button" @click="selected = 'custom'"
                                :class="selected === 'custom' ? 'bg-white text-[#1c1c1c] shadow-xl scale-[1.01]' : 'bg-[#c9c9c4] text-[#1c1c1c]/85 hover:bg-[#d8d8d3]'"
                                class="w-full text-left rounded-[20px] px-4 sm:px-6 py-4 sm:py-5 transition-all duration-300 flex items-center justify-between cursor-pointer">
                            <div>
                                <p class="text-sm font-semibold">Systèmes, ERP &amp; Sur mesure</p>
                                <p class="text-xs text-[#525252] mt-0.5">ERP Laravel, plateforme web ou automatisations</p>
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
                            <x-author-avatar size="size-9" border="border border-white/25" :site="$site" />
                            <div>
                                <p class="text-xs font-semibold text-white">{{ $site['site_name'] }}</p>
                                <p class="text-[11px] text-white/55">{{ \App\Models\SiteSetting::authorBio($site) }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Dynamic Details Panel --}}
                <div class="lg:col-span-7 rounded-[22px] sm:rounded-[28px] bg-white/[0.04] border border-white/10 p-5 sm:p-10 lg:p-12">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-7 border-b border-white/10">
                        <div>
                            <p class="text-xs text-white/55" x-text="plans[selected].prefix"></p>
                            <p class="mt-1 text-3xl sm:text-5xl font-semibold text-white tracking-tight" x-text="plans[selected].price"></p>
                        </div>
                        <a :href="'{{ route('contact') }}?sujet=' + encodeURIComponent(plans[selected].sujet)" class="inline-flex items-center justify-center px-6 py-3.5 rounded-full bg-[#f5f5e9] hover:bg-[#2563eb] text-[#1c1c1c] hover:text-white text-xs sm:text-sm font-semibold transition-colors" x-text="plans[selected].cta"></a>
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
@endif
