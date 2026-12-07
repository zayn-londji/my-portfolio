{{-- ========================================================
     3. KORA SERVICES — EXACT OUTER SOFT FRAME + REAL MOCKUPS + GLASS QUOTES
    ======================================================== --}}
@php
    $serviceCards = [
        [
            'num' => '01',
            'badge' => 'Stratégie & Acquisition',
            'title' => 'Une visibilité durable qui attire les bons décideurs.',
            'desc' => 'Positionnement, identité de marque, référencement naturel (SEO), Google Business Profile et campagnes SEA alignés sur vos objectifs réels.',
            'pills' => ['Audit & Stratégie SEO', 'Google Business Profile', 'Campagnes SEA', 'Branding & Identité', 'Rédaction éditoriale', 'Maillage & Contenu'],
            'quote' => '« Il a su capter l’essence de mon expertise juridique pour la transposer efficacement en ligne. Je touche aujourd’hui une clientèle hautement qualifiée. »',
            'author' => 'Marius Feudjio',
            'role' => 'Business Lawyer · Recovery & Litigation',
            'image' => 'images/mockups/marius-feudjio.png',
        ],
        [
            'num' => '02',
            'badge' => 'Web & Outils Métier',
            'title' => 'Des plateformes rapides et des outils internes vraiment utiles.',
            'desc' => 'Sites haute finition sous WordPress ou Drupal, et applications métier pragmatiques sous Laravel (ERP interne, portails, tableaux de bord).',
            'pills' => ['ERP sur mesure Laravel', 'Sites WordPress & Drupal', 'Architecture B2B', 'Portails clients', 'Tableaux de bord', 'Performance & Sécurité'],
            'quote' => '« Coordonner et piloter la stratégie digitale de nos filiales — DRILCON GROUP, DRILCON AQUA & DRILCON HOME — a été un formidable accélérateur. »',
            'author' => 'Arole Fogue',
            'role' => 'Founder & CEO · Drilcon Group',
            'image' => 'images/mockups/drilcon-group.png',
        ],
        [
            'num' => '03',
            'badge' => 'SEO & Croissance Organique',
            'title' => 'Des résultats organiques mesurables sur Google.',
            'desc' => 'Architecture sémantique, optimisation technique, données structurées et suivi continu des positions pour transformer votre site en actif rentable.',
            'pills' => ['SEO Technique', 'Architecture sémantique', 'SEO Local & Maps', 'Tracking & Analytics', 'Conversion & UX', 'Pilotage KPIs'],
            'quote' => '« Entre la structuration de nos processus, nos tableaux de données et notre nouveau site web, nos équipes gagnent un temps précieux chaque jour. »',
            'author' => 'Zagari Gantar Kongnu',
            'role' => 'PDG · OGTI Safety Center',
            'image' => 'images/mockups/ogti-safety-center.jpg',
        ],
        [
            'num' => '04',
            'badge' => 'IA, Automatisations & Motion',
            'title' => 'Des workflows IA fiables et des vidéos à fort impact.',
            'desc' => 'Serveurs MCP, publication automatisée en 1 clic, plateformes sur mesure et production vidéo Motion Design & IA (9:16 et 16:9).',
            'pills' => ['Connecteurs MCP', 'Publication IA 1-clic', 'Motion Design 9:16 / 16:9', 'Production Vidéo IA', 'Workflows API', 'Direction Artistique'],
            'quote' => '« Des systèmes connectés et des contenus visuels qui accélèrent l’exécution sans jamais sacrifier la finition. »',
            'author' => 'Plateforme & Studio',
            'role' => 'KmerTrade · Zayn Studio',
            'image' => 'images/mockups/kmertrade.png',
        ],
    ];
@endphp

<section id="services" class="relative bg-[#f5f5e9] py-24 sm:py-32 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1440px] mx-auto">
        {{-- Kora Editorial Services Header --}}
        <div data-reveal class="max-w-[820px]">
            <h2 class="text-5xl sm:text-6xl lg:text-[4.5rem] font-semibold tracking-[-0.04em] text-[#242424] leading-none">
                Services<span class="text-[#2563eb]">.</span>
            </h2>
            <p class="mt-7 text-2xl sm:text-3xl lg:text-[2.1rem] font-medium tracking-[-0.025em] text-[#242424] leading-[1.28]">
                En unifiant stratégie, visibilité et outils sur mesure, nos clients constatent une
                <span class="text-[#2563eb] font-semibold">accélération nette de leur impact digital</span>
                dès les premiers mois.
            </p>
            <p class="mt-3 text-xs text-[#737373]">
                Basé sur les projets menés en SEO, accompagnement A→Z, ERP métier et automatisation.
            </p>
        </div>

        {{-- Kora Animated Horizontal Comparison Bar --}}
        <div data-reveal class="mt-10 space-y-3">
            <div class="w-full h-11 rounded-2xl bg-black/[0.04] overflow-hidden relative">
                <div data-bar-target="100%" class="h-full rounded-2xl bg-[#2563eb] text-white px-5 flex items-center justify-between text-xs font-semibold whitespace-nowrap">
                    <span>Avec un système structuré (A → Z)</span>
                    <span class="hidden sm:inline">Visibilité + Outils + Autonomie</span>
                </div>
            </div>
            <div class="w-full h-11 rounded-2xl bg-black/[0.04] overflow-hidden relative">
                <div data-bar-target="44%" class="h-full rounded-2xl bg-[#deded3] text-[#525252] px-5 flex items-center justify-between text-xs font-medium whitespace-nowrap">
                    <span>Actions isolées</span>
                    <span class="hidden sm:inline">Résultats fragmentés</span>
                </div>
            </div>
        </div>

        {{-- Kora Exact Sticky Stacking Split Service Cards (Soft Outer Cream Frame!) --}}
        <div class="mt-14 space-y-8">
            @foreach ($serviceCards as $idx => $card)
                <div class="lg:sticky rounded-[36px] sm:rounded-[42px] bg-[#f7f7ed] border border-black/[0.05] shadow-[0_14px_42px_rgba(13,17,24,0.06)] p-3 sm:p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch"
                     style="top: {{ 88 + ($idx * 18) }}px">
                    {{-- Left Pure White Card --}}
                    <div class="lg:col-span-6 rounded-[28px] sm:rounded-[32px] bg-white border border-black/[0.04] p-8 sm:p-11 flex flex-col justify-between">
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

                            <p class="mt-4 text-sm text-[#616161] leading-relaxed">
                                {{ $card['desc'] }}
                            </p>

                            <div class="mt-7 pt-6 border-t border-black/[0.05]">
                                <p class="text-[10px] uppercase tracking-[0.16em] text-[#9c9c9c] font-semibold mb-3.5">Ce qui est déployé</p>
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
                            <a href="{{ route('contact') }}" class="group inline-flex items-center justify-center gap-2.5 w-full py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs sm:text-sm font-semibold transition-all hover:shadow-lg hover:shadow-[#2563eb]/25">
                                <span>Démarrer sur ce pilier</span>
                                <x-icon-arrow direction="up-right" class="size-3.5" />
                            </a>
                        </div>
                    </div>

                    {{-- Right Real Project Mockup + Kora Bottom-Right Dark Glass Quote --}}
                    <div class="lg:col-span-6 rounded-[28px] sm:rounded-[32px] overflow-hidden relative min-h-[400px] lg:min-h-[520px] bg-[#0d1118] group">
                        <img src="{{ asset($card['image']) }}" alt="{{ $card['badge'] }}" class="w-full h-full object-cover object-top group-hover:scale-[1.03] transition-transform duration-700">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/15 to-transparent pointer-events-none"></div>

                        {{-- Floating Glassmorphic Quote Overlay (Exact Kora bottom-right placement) --}}
                        <div class="absolute bottom-4 right-4 left-4 sm:left-auto sm:w-[340px] rounded-[20px] bg-black/60 backdrop-blur-md border border-white/15 p-5 text-white shadow-2xl">
                            <div class="flex items-center gap-1 mb-2.5">
                                @for ($s = 0; $s < 5; $s++)
                                    <span class="size-1.5 rounded-full bg-[#60a5fa]"></span>
                                @endfor
                            </div>
                            <p class="text-xs sm:text-[13px] text-white/95 leading-relaxed font-medium">
                                {{ $card['quote'] }}
                            </p>
                            <div class="mt-3.5 flex items-center gap-2.5">
                                <span class="size-7 rounded-full bg-[#2563eb] text-white text-[10px] font-bold flex items-center justify-center shrink-0">
                                    {{ mb_substr($card['author'], 0, 2) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-white truncate">{{ $card['author'] }}</p>
                                    <p class="text-[10px] text-white/65 truncate">{{ $card['role'] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
