{{-- ========================================================
     3. KORA SERVICES — EXACT OUTER SOFT FRAME + REAL MOCKUPS + GLASS QUOTES
    ======================================================== --}}
@php
    $site = $site ?? \App\Models\SiteSetting::allKeyed();
    $showVideoService = filter_var($site['home_show_video_service'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $servicesTitle = $site['home_services_title'] ?? 'Comment je peux vous aider';
    $defaultLead = $showVideoService
        ? 'Chaque entreprise fait face à un frein prioritaire : manquer de clients qualifiés, convertir trop peu sur son site ou perdre des heures sur l’opérationnel. Voici les quatre leviers sur lesquels j’interviens.'
        : 'Chaque entreprise fait face à un frein prioritaire : manquer de clients qualifiés, convertir trop peu sur son site ou perdre des heures sur l’opérationnel. Voici les trois leviers sur lesquels j’interviens.';
    $servicesLead = $site['home_services_lead'] ?? $defaultLead;
    if (! $showVideoService) {
        $servicesLead = str_replace('quatre leviers', 'trois leviers', $servicesLead);
    }

    $serviceCards = [
        [
            'num' => '01',
            'badge' => 'SEO, Google Ads & Meta Ads',
            'title' => 'Attirez un flux régulier de clients qualifiés sur Google et les réseaux sociaux.',
            'desc' => 'J’allie référencement naturel (SEO) pour vous positionner durablement sur Google et campagnes publicitaires ciblées (Google Ads, Meta Ads) pour générer rapidement des prospects qualifiés, avec un suivi rigoureux de chaque budget investi.',
            'pills' => ['Référencement naturel (SEO)', 'Campagnes Google Ads', 'Campagnes Meta Ads', 'Google Business Profile', 'Tracking & suivi des leads'],
            'cta_label' => 'Parler d’acquisition & publicité',
            'cta_sujet' => 'SEO, SEA & Acquisition',
            'example_label' => 'Exemple concret · Acquisition',
            'example_text' => 'OGTI Safety Center & Marius Feudjio : 1re position Google sur des requêtes métiers stratégiques, SEO local et campagnes publicitaires ciblées.',
            'image' => 'images/editorial/service-acquisition.webp',
            'image_alt' => 'Illustration éditoriale d’acquisition clients par SEO, Google Ads et demandes qualifiées',
        ],
        [
            'num' => '02',
            'badge' => 'Sites Web, Plateformes & ERP Métier',
            'title' => 'Transformez votre site en levier commercial et équipez vos équipes d’outils fiables.',
            'desc' => 'Je conçois des sites web professionnels (WordPress, Drupal ou sur mesure) pensés pour inspirer confiance et convertir, ainsi que des plateformes et ERP/CRM internes sous Laravel pour centraliser clients, chantiers, encaissements et dépenses.',
            'pills' => ['Sites corporate WordPress & Drupal', 'Plateformes web sur mesure', 'ERP & CRM métier (Laravel)', 'Refonte & performance', 'Intégration CRM (Zoho, formulaires)'],
            'cta_label' => 'Discuter d’un site ou outil métier',
            'cta_sujet' => 'Développement Web WordPress / Drupal',
            'example_label' => 'Exemple concret · Web & ERP',
            'example_text' => 'DRILCON GROUP : site corporate multi-filiales (AQUA, HOME), campagnes d’acquisition et développement d’un ERP/CRM interne complet.',
            'image' => 'images/editorial/service-web-erp.webp',
            'image_alt' => 'Illustration éditoriale d’un site web corporate accompagné d’un tableau de bord ERP métier',
        ],
        [
            'num' => '03',
            'badge' => 'Automatisation, IA & Pilotage Data',
            'title' => 'Éliminez les tâches répétitives et gagnez en visibilité sur votre activité.',
            'desc' => 'Je relie vos outils existants et déploie des automatisations fiables : qualification des demandes, relances commerciales, synchronisation CRM, tableaux de bord de suivi et workflows IA utiles au quotidien.',
            'pills' => ['Automatisation (n8n, Make)', 'Marketing automation & relances', 'Connexion CRM & formulaires', 'Tableaux de bord & Data', 'Workflows & assistants IA'],
            'cta_label' => 'Automatiser mes processus',
            'cta_sujet' => 'Automatisation, IA & Data',
            'example_label' => 'Exemple concret · Systèmes & Data',
            'example_text' => 'OGTI Safety Center & Mixxit : structuration des processus, tableaux de bord décisionnels et connexion du site web aux outils CRM.',
            'image' => 'images/editorial/service-automation.webp',
            'image_alt' => 'Illustration éditoriale d’un flux automatisé reliant formulaire, CRM, email et rapport',
        ],
    ];

    if ($showVideoService) {
        $serviceCards[] = [
            'num' => '04',
            'badge' => 'Motion Design & Production Vidéo IA',
            'title' => 'Valorisez vos offres et captez l’attention avec des vidéos professionnelles.',
            'desc' => 'Je produis des vidéos courtes, animations graphiques et capsules assistées par IA (formats 9:16 et 16:9) pensées pour vos campagnes publicitaires, présentations d’offres et réseaux sociaux.',
            'pills' => ['Vidéos publicitaires (9:16)', 'Vidéos de présentation (16:9)', 'Motion Design & habillage', 'Direction artistique & script', 'Production vidéo assistée par IA'],
            'cta_label' => 'Produire des contenus vidéo',
            'cta_sujet' => 'Motion Design & Vidéo IA',
            'example_label' => 'Formats livrés · Vidéo & Motion',
            'example_text' => 'Capsules 9:16 (Reels, Ads, LinkedIn) et 16:9 calibrées sur votre charte de marque pour soutenir vos campagnes et lancements.',
            'image' => 'images/mockups/kmertrade.webp',
            'image_alt' => 'Motion Design & Production Vidéo IA',
        ];
    }
@endphp

<section id="services" class="relative bg-[#f5f5e9] py-24 sm:py-32 px-2.5 sm:px-6 lg:px-8">
    <div class="max-w-[1440px] mx-auto">
        {{-- Kora Editorial Services Header --}}
        <div data-reveal class="max-w-[820px]">
            <h2 class="text-5xl sm:text-6xl lg:text-[4.5rem] font-semibold tracking-[-0.04em] text-[#242424] leading-none">
                {{ $servicesTitle }}<span class="text-[#2563eb]">.</span>
            </h2>
            <p class="mt-7 text-2xl sm:text-3xl lg:text-[2.1rem] font-medium tracking-[-0.025em] text-[#242424] leading-[1.28]">
                {{ $servicesLead }}
            </p>
            <p class="mt-3 text-xs text-[#737373]">
                Activables séparément sur un besoin précis, ou coordonnés ensemble dans un accompagnement complet.
            </p>
        </div>

        <div data-reveal class="mt-8 flex flex-wrap gap-2.5">
            @foreach (['Générer des demandes qualifiées', 'Renforcer votre crédibilité en ligne', 'Fluidifier vos opérations internes'] as $outcome)
                <span class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2.5 text-xs sm:text-sm font-medium text-[#242424] border border-black/[0.05]">
                    <span class="size-1.5 rounded-full bg-[#2563eb]"></span>{{ $outcome }}
                </span>
            @endforeach
        </div>

        {{-- Kora Exact Sticky Stacking Split Service Cards (Soft Outer Cream Frame!) --}}
        <div class="mt-14 space-y-8">
            @foreach ($serviceCards as $idx => $card)
                <div class="lg:sticky rounded-[28px] sm:rounded-[42px] bg-[#f7f7ed] border border-black/[0.05] shadow-[0_14px_42px_rgba(13,17,24,0.06)] p-2.5 sm:p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch"
                     style="top: {{ 88 + ($idx * 18) }}px">
                    {{-- Left Pure White Card --}}
                    <div class="lg:col-span-6 rounded-[22px] sm:rounded-[32px] bg-white border border-black/[0.04] p-5 sm:p-10 lg:p-11 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#f5f5e9] text-xs font-medium text-[#242424]">
                                    <span class="size-2 rounded-full bg-[#2563eb]"></span>
                                    {{ $card['badge'] }}
                                </span>
                                <span class="text-xs font-mono text-[#9c9c9c]">{{ $card['num'] }}</span>
                            </div>

                            <h3 class="mt-7 text-2xl sm:text-3xl lg:text-[2.1rem] font-semibold tracking-[-0.03em] text-[#242424] leading-[1.15]">
                                {{ $card['title'] }}
                            </h3>

                            <p class="mt-4 text-base text-[#525252] leading-relaxed">
                                {{ $card['desc'] }}
                            </p>

                            <div class="mt-7 pt-6 border-t border-black/[0.05]">
                                <p class="text-[10px] uppercase tracking-[0.16em] text-[#9c9c9c] font-semibold mb-3.5">Livrables &amp; interventions</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($card['pills'] as $pill)
                                        <span class="px-3.5 py-1.5 rounded-full bg-[#f7f7ed] border border-black/[0.04] text-xs font-medium text-[#242424]">
                                            {{ $pill }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="mt-8">
                            <a href="{{ route('contact', ['sujet' => $card['cta_sujet']]) }}" class="group inline-flex items-center justify-center gap-2.5 w-full py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs sm:text-sm font-semibold transition-all hover:shadow-lg hover:shadow-[#2563eb]/25">
                                <span>{{ $card['cta_label'] }}</span>
                                <x-icon-arrow direction="up-right" class="size-3.5" />
                            </a>
                        </div>
                    </div>

                    {{-- Right Real Project Mockup + Kora Bottom-Right Dark Glass Concrete Example --}}
                    <div class="lg:col-span-6 rounded-[28px] sm:rounded-[32px] overflow-hidden relative min-h-[400px] lg:min-h-[520px] bg-[#0d1118] group">
                        @php $srvImgDims = app(\App\Services\SeoService::class)->imageDimensions($card['image']); @endphp
                        <img src="{{ asset($card['image']) }}" alt="{{ $card['image_alt'] ?? $card['badge'] }}" @if(!empty($srvImgDims['width'])) width="{{ $srvImgDims['width'] }}" height="{{ $srvImgDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full h-full object-cover object-top group-hover:scale-[1.03] transition-transform duration-700">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/15 to-transparent pointer-events-none"></div>
                        @if (isset($card['image_credit_url']))
                            <a href="{{ $card['image_credit_url'] }}" target="_blank" rel="noopener noreferrer" class="absolute top-4 right-4 z-[1] rounded-full border border-white/20 bg-black/35 px-3 py-1.5 text-[10px] font-medium text-white/85 backdrop-blur-md hover:bg-black/55 transition-colors">{{ $card['image_credit'] }}</a>
                        @endif

                        {{-- Floating Glassmorphic Concrete Example Overlay --}}
                        <div class="absolute bottom-4 right-4 left-4 sm:left-auto sm:w-[350px] rounded-[20px] bg-black/62 backdrop-blur-md border border-white/15 p-5 text-white shadow-2xl">
                            <p class="inline-flex items-center gap-2 text-[10px] font-semibold uppercase tracking-[0.14em] text-[#93c5fd]">
                                <span class="size-1.5 rounded-full bg-[#60a5fa]"></span>
                                {{ $card['example_label'] }}
                            </p>
                            <p class="mt-2.5 text-xs sm:text-[13px] text-white/92 leading-relaxed font-medium">
                                {{ $card['example_text'] }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
