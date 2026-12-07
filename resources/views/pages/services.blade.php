@extends('layouts.app')

@section('title', 'Services & Accompagnement — Zayn LONDJI')
@section('meta_description', 'Stratégie digitale, acquisition SEO/SEA, sites WordPress & Drupal, ERP sur mesure Laravel, automatisations IA & MCP, et production Motion Design & Vidéo IA.')

@section('content')
    @php
        $heroWords = ['Un', 'interlocuteur', 'unique,', 'de', 'la', 'stratégie', 'au', 'déploiement.'];

        $pillars = [
            [
                'id' => 'acquisition',
                'num' => '01',
                'badge' => 'SEO, SEA & Acquisition',
                'title' => 'Dominez Google durablement (SEO) et accélérez immédiatement grâce au SEA.',
                'desc' => 'Nous combinons référencement naturel (SEO technique, éditorial & local), publicités Google Ads / Meta Ads (SEA), branding et mesure Data pour générer un flux régulier de prospects qualifiés.',
                'outcomes' => [
                    'Audit SEO complet, architecture sémantique & maillage interne',
                    'Campagnes SEA (Google Ads & Meta Ads) pilotées au coût par lead',
                    'Optimisation Google Business Profile & référencement local',
                    'Branding, rédaction éditoriale & landing pages haute conversion',
                    'Tracking Data fiable & tableaux de bord de suivi (Looker Studio)',
                ],
                'ideal_for' => 'Cabinets, dirigeants, PME et groupes souhaitant structurer une acquisition prévisible.',
                'image' => 'images/mockups/marius-feudjio.png',
                'quote' => '« Il a su capter l’essence de mon expertise juridique pour la transposer efficacement en ligne. Je touche aujourd’hui une clientèle hautement qualifiée. »',
                'author' => 'Marius Feudjio',
                'role' => 'Business Lawyer · Recovery & Litigation',
            ],
            [
                'id' => 'systemes',
                'num' => '02',
                'badge' => 'Développement Web WordPress & Outils Métier',
                'title' => 'Des sites WordPress sur mesure et des outils métier taillés pour vos opérations.',
                'desc' => 'Expertise poussée en développement web WordPress (vitrines, plateformes, refontes orientées SEO & conversion), Drupal, ainsi que création d’outils internes pragmatiques sous Laravel (ERP, portails clients).',
                'outcomes' => [
                    'Développement Web WordPress sur mesure (rapide, sécurisé, SEO-ready)',
                    'Sites corporate, institutionnels & refontes WordPress / Drupal',
                    'Applications métier & ERP légers sous Laravel / Livewire',
                    'Optimisation Core Web Vitals, sécurité & architecture évolutive',
                    'Propriété complète du site, du code et de vos données',
                ],
                'ideal_for' => 'Organisations lassées d’empiler des SaaS ou cherchant un socle web irréprochable.',
                'image' => 'images/mockups/drilcon-group.png',
                'quote' => '« Coordonner et piloter la stratégie digitale de nos filiales — DRILCON GROUP, DRILCON AQUA & DRILCON HOME — a été un formidable accélérateur. »',
                'author' => 'Arole Fogue',
                'role' => 'Founder & CEO · DRILCON GROUP',
            ],
            [
                'id' => 'ia',
                'num' => '03',
                'badge' => 'Automatisation, IA & Data',
                'title' => 'Automatisez vos tâches répétitives et votre marketing pour gagner des heures chaque semaine.',
                'desc' => 'Fini les copier-coller et les relances oubliées : nous déployons vos scénarios de marketing automation, l’automatisation des tâches opérationnelles, des connecteurs IA/MCP et une lecture claire de vos données.',
                'outcomes' => [
                    'Automatisation des tâches répétitives (n8n, Make, Zapier, APIs)',
                    'Marketing automation : capture, qualification, CRM & relances',
                    'Serveurs & connecteurs MCP branchés sur vos outils métier',
                    'Publication éditoriale automatisée & assistants IA internes',
                    'Centralisation légère de la Data & reporting décisionnel',
                ],
                'ideal_for' => 'Équipes qui veulent gagner des heures chaque semaine sur leurs opérations récurrentes.',
                'image' => 'images/mockups/ogti-safety-center.jpg',
                'quote' => '« Entre la structuration de nos processus, la clarté de nos tableaux de données et la performance de notre nouveau site web, nos équipes gagnent un temps précieux chaque jour. »',
                'author' => 'Zagari Gantar Kongnu',
                'role' => 'PDG · OGTI Safety Center',
            ],
            [
                'id' => 'motion',
                'num' => '04',
                'badge' => 'Motion Design & Production Vidéo IA',
                'title' => 'Des vidéos à forte finition pour capter l’attention dès la première seconde.',
                'desc' => 'Direction artistique, capsules Motion Design (Reels 9:16 et formats 16:9) et production vidéo assistée par IA avec synchronisation rythmique, voix et sound design calibrés sur votre identité.',
                'outcomes' => [
                    'Écriture de script & direction artistique sur mesure',
                    'Motion Design 9:16 (Reels, Shorts, LinkedIn) & 16:9',
                    'Production vidéo générative IA de niveau studio',
                    'Habillage graphique, typographie cinétique & sound design',
                    'Déclinaisons multi-formats prêtes pour vos campagnes',
                ],
                'ideal_for' => 'Marques, dirigeants et entreprises voulant élever immédiatement leur image perçue.',
                'image' => 'images/mockups/kmertrade.png',
                'has_video' => true,
                'video_src' => file_exists(public_path('videos/motion-showreel.mp4')) ? asset('videos/motion-showreel.mp4') : null,
                'quote' => '« Des contenus visuels et des vidéos Motion/IA avec une exigence de finition rare. »',
                'author' => 'Zayn Motion Studio',
                'role' => 'Direction Artistique & Vidéo IA',
            ],
        ];

        $phases = [
            ['num' => '01', 'title' => 'Diagnostic', 'desc' => 'Analyse claire de votre contexte, vos priorités et les freins réels à lever en premier.'],
            ['num' => '02', 'title' => 'Architecture', 'desc' => 'Feuille de route concrète, priorisée et alignée sur vos ressources et votre calendrier.'],
            ['num' => '03', 'title' => 'Déploiement', 'desc' => 'Exécution directe de la marque, du web, du SEO, des outils métier ou des workflows IA.'],
            ['num' => '04', 'title' => 'Autonomie', 'desc' => 'Documentation, transfert de compétences et pilotage continu pour pérenniser les résultats.'],
        ];
    @endphp

    {{-- ========================================================
         1. KORA DARK ROUNDED EDITORIAL HERO
        ======================================================== --}}
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1560px] mx-auto rounded-[28px] sm:rounded-[40px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-36 pb-12 sm:pb-16 shadow-xl">
            <img src="{{ asset('images/editorial/hero-backdrop.jpg') }}" alt="Services Zayn LONDJI" class="absolute inset-0 w-full h-full object-cover object-center opacity-80">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/90 via-[#0d1118]/65 to-[#0d1118]/45 pointer-events-none"></div>

            <div class="relative z-10 max-w-4xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-[11px] sm:text-xs font-medium text-white/90 mb-6 sm:mb-7">
                    <span class="size-2 rounded-full bg-[#2563eb]"></span>
                    <span>Services &amp; Accompagnement</span>
                </span>

                <h1 class="text-[clamp(2.1rem,5vw,4.8rem)] font-semibold leading-[1.06] tracking-[-0.035em] text-white text-balance">
                    @foreach ($heroWords as $i => $word)
                        <span class="hero-word mr-[0.22em]" style="animation-delay: {{ 100 + ($i * 55) }}ms">{{ $word }}</span>
                    @endforeach
                </h1>

                <p class="hero-word mt-5 sm:mt-6 text-sm sm:text-lg text-white/80 leading-relaxed max-w-2xl" style="animation-delay: 580ms">
                    Quatre pôles complémentaires qui peuvent être activés séparément ou coordonnés ensemble dans un accompagnement clé en main.
                </p>

                {{-- Quick Jump Pills --}}
                <div class="hero-word mt-8 flex flex-wrap items-center gap-2.5" style="animation-delay: 720ms">
                    <a href="#acquisition" class="px-4 py-2.5 rounded-full bg-white/10 hover:bg-[#2563eb] border border-white/15 text-xs font-semibold text-white transition-colors">01 · Stratégie &amp; SEO/SEA</a>
                    <a href="#systemes" class="px-4 py-2.5 rounded-full bg-white/10 hover:bg-[#2563eb] border border-white/15 text-xs font-semibold text-white transition-colors">02 · Web &amp; ERP Laravel</a>
                    <a href="#ia" class="px-4 py-2.5 rounded-full bg-white/10 hover:bg-[#2563eb] border border-white/15 text-xs font-semibold text-white transition-colors">03 · IA &amp; MCP</a>
                    <a href="#motion" class="px-4 py-2.5 rounded-full bg-white/10 hover:bg-[#2563eb] border border-white/15 text-xs font-semibold text-white transition-colors">04 · Motion &amp; Vidéo IA</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================
         2. FOUR KORA SOFT-FRAMED SPLIT SERVICE PILLARS + VIDEO MODAL
        ======================================================== --}}
    <section class="py-16 sm:py-24 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]" x-data="{ videoOpen: false, closeVideo() { this.videoOpen = false; if (this.$refs.motionVideo) { this.$refs.motionVideo.pause(); } } }">
        <div class="max-w-[1440px] mx-auto space-y-10 sm:space-y-14">
            @foreach ($pillars as $pillar)
                <div id="{{ $pillar['id'] }}" data-reveal class="scroll-mt-28 rounded-[30px] sm:rounded-[42px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-5 shadow-md grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">
                    {{-- Left White Editorial Card --}}
                    <div class="lg:col-span-6 rounded-[24px] sm:rounded-[32px] bg-white border border-black/[0.04] p-6 sm:p-11 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#f5f5e9] text-xs font-semibold text-[#242424]">
                                    <span class="size-2 rounded-full bg-[#2563eb]"></span>
                                    {{ $pillar['badge'] }}
                                </span>
                                <span class="text-xs font-mono text-[#9c9c9c]">{{ $pillar['num'] }}</span>
                            </div>

                            <h2 class="mt-6 text-2xl sm:text-3xl lg:text-[2.15rem] font-semibold tracking-[-0.03em] text-[#242424] leading-[1.16]">
                                {{ $pillar['title'] }}
                            </h2>

                            <p class="mt-4 text-sm sm:text-base text-[#525252] leading-relaxed">
                                {{ $pillar['desc'] }}
                            </p>

                            <div class="mt-7 pt-6 border-t border-black/[0.06]">
                                <p class="text-[10px] uppercase tracking-[0.16em] text-[#9c9c9c] font-semibold mb-4">Ce qui est livré</p>
                                <ul class="space-y-2.5">
                                    @foreach ($pillar['outcomes'] as $item)
                                        <li class="flex items-start gap-2.5 text-sm text-[#242424]">
                                            <span class="size-5 rounded-full bg-[#2563eb]/10 text-[#2563eb] flex items-center justify-center shrink-0 text-[10px] font-bold mt-0.5">✓</span>
                                            <span>{{ $item }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="mt-6 rounded-2xl bg-[#f7f7ed] px-4 py-3 text-xs text-[#525252]">
                                <strong class="text-[#242424]">Idéal pour :</strong> {{ $pillar['ideal_for'] }}
                            </div>
                        </div>

                        <div class="mt-8">
                            <a href="{{ route('contact') }}" class="group inline-flex items-center justify-center gap-2.5 w-full py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs sm:text-sm font-semibold shadow-lg shadow-[#2563eb]/20 transition-all">
                                <span>Discuter de ce pilier</span>
                                <x-icon-arrow direction="up-right" class="size-3.5" />
                            </a>
                        </div>
                    </div>

                    {{-- Right Real Project Visual + Optional Clickable Video Play Trigger + Glassmorphic Quote --}}
                    <div
                        @if (!empty($pillar['has_video']))
                            @click="videoOpen = true; $nextTick(() => { if ($refs.motionVideo) $refs.motionVideo.play(); })"
                        @endif
                        class="lg:col-span-6 rounded-[24px] sm:rounded-[32px] overflow-hidden relative min-h-[340px] lg:min-h-[540px] bg-[#0d1118] group {{ !empty($pillar['has_video']) ? 'cursor-pointer' : '' }}"
                    >
                        <img src="{{ asset($pillar['image']) }}" alt="{{ $pillar['badge'] }}" class="w-full h-full object-cover object-top group-hover:scale-[1.03] transition-transform duration-700 {{ !empty($pillar['has_video']) ? 'brightness-[0.75]' : '' }}">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent pointer-events-none"></div>

                        @if (!empty($pillar['has_video']))
                            <div class="absolute inset-0 flex flex-col items-center justify-center pb-20 z-10">
                                <span class="size-20 sm:size-24 rounded-full bg-white/20 backdrop-blur-md border border-white/45 group-hover:bg-[#2563eb] group-hover:border-[#2563eb] group-hover:scale-110 transition-all duration-300 flex items-center justify-center shadow-2xl">
                                    <svg class="size-8 sm:size-9 text-white translate-x-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5.14v14l11-7-11-7z"/></svg>
                                </span>
                                <span class="mt-3 px-4 py-1.5 rounded-full bg-black/55 backdrop-blur-md border border-white/15 text-xs font-semibold text-white">
                                    Lire la démo vidéo IA &amp; Motion
                                </span>
                            </div>
                        @endif

                        <div class="absolute bottom-4 left-4 right-4 sm:left-auto sm:right-5 sm:bottom-5 sm:w-[360px] rounded-[20px] bg-black/62 backdrop-blur-md border border-white/15 p-5 text-white shadow-2xl">
                            <div class="flex items-center gap-1 mb-2.5">
                                @for ($s = 0; $s < 5; $s++)
                                    <span class="size-1.5 rounded-full bg-[#60a5fa]"></span>
                                @endfor
                            </div>
                            <p class="text-xs sm:text-[13px] text-white/95 leading-relaxed font-medium">
                                {{ $pillar['quote'] }}
                            </p>
                            <div class="mt-3.5 flex items-center gap-2.5">
                                <span class="size-7 rounded-full bg-[#2563eb] text-white text-[10px] font-bold flex items-center justify-center shrink-0">
                                    {{ mb_substr($pillar['author'], 0, 2) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-white truncate">{{ $pillar['author'] }}</p>
                                    <p class="text-[10px] text-white/65 truncate">{{ $pillar['role'] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Interactive Motion / AI Video Lightbox Modal --}}
        <div x-show="videoOpen" x-cloak x-transition.opacity @keydown.escape.window="closeVideo()"
             class="fixed inset-0 z-[100] bg-black/92 backdrop-blur-md flex items-center justify-center p-4 sm:p-8" @click.self="closeVideo()">
            <button type="button" @click="closeVideo()" class="fixed top-6 right-6 size-11 rounded-full bg-white/15 hover:bg-white text-white hover:text-[#0d1118] flex items-center justify-center text-lg font-bold transition-colors cursor-pointer" aria-label="Fermer la vidéo">
                ✕
            </button>

            <div class="w-full max-w-4xl rounded-[28px] overflow-hidden bg-[#0d1118] border border-white/15 shadow-2xl">
                @if (file_exists(public_path('videos/motion-showreel.mp4')))
                    <video x-ref="motionVideo" controls playsinline class="w-full max-h-[80vh] bg-black">
                        <source src="{{ asset('videos/motion-showreel.mp4') }}" type="video/mp4">
                    </video>
                @else
                    <div class="p-10 sm:p-16 text-center text-white">
                        <span class="inline-flex size-16 rounded-full bg-[#2563eb]/20 text-[#60a5fa] items-center justify-center mb-5">
                            <svg class="size-7 translate-x-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5.14v14l11-7-11-7z"/></svg>
                        </span>
                        <h3 class="text-2xl font-semibold">Lecteur vidéo Motion &amp; IA prêt</h3>
                        <p class="mt-3 text-sm text-white/70 max-w-md mx-auto leading-relaxed">
                            Dépose simplement ta vidéo dans <code class="px-2 py-0.5 rounded bg-white/10 text-[#93c5fd]">public/videos/motion-showreel.mp4</code> et elle se lancera automatiquement ici au clic.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ========================================================
         3. KORA 4-PHASE INTERACTIVE PROCESS ACCORDION
        ======================================================== --}}
    <section class="py-16 sm:py-24 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]" x-data="{ active: 0 }">
        <div class="max-w-[1440px] mx-auto">
            <div data-reveal class="max-w-2xl mb-10">
                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-[#2563eb]">Notre méthode</span>
                <h2 class="mt-3 text-3xl sm:text-5xl font-semibold tracking-[-0.035em] text-[#242424] leading-tight">
                    Quatre étapes claires pour passer de l’idée aux résultats.
                </h2>
            </div>

            <div data-reveal class="rounded-[30px] sm:rounded-[34px] bg-[#f7f7ed] border border-black/[0.05] p-3 shadow-xs">
                <div class="flex flex-col lg:flex-row gap-3">
                    @foreach ($phases as $index => $phase)
                        <div
                            @click="active = {{ $index }}"
                            @mouseenter="active = {{ $index }}"
                            :class="active === {{ $index }}
                                ? 'lg:flex-[2.4] bg-[#1c1c1c] text-white shadow-xl border-transparent'
                                : 'lg:flex-1 bg-white text-[#242424] border-black/[0.04] hover:border-black/10'"
                            class="kora-phase-card cursor-pointer rounded-[24px] border p-7 flex flex-col justify-between min-h-[220px] lg:min-h-[320px]"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-medium" :class="active === {{ $index }} ? 'text-white/60' : 'text-[#9c9c9c]'">
                                    Phase <strong :class="active === {{ $index }} ? 'text-white' : 'text-[#242424]'">{{ $phase['num'] }}</strong>
                                </span>
                                <div class="flex items-center gap-1.5">
                                    @for ($d = 0; $d < 4; $d++)
                                        <span :class="{{ $d }} === {{ $index }} ? 'bg-[#2563eb]' : (active === {{ $index }} ? 'bg-white/25' : 'bg-black/15')" class="size-1.5 rounded-full"></span>
                                    @endfor
                                </div>
                            </div>

                            <div class="mt-auto pt-8">
                                <h3 class="text-xl sm:text-2xl font-semibold tracking-tight">{{ $phase['title'] }}</h3>
                                <p x-show="active === {{ $index }}" x-transition.opacity.duration.300ms class="mt-2.5 text-xs sm:text-sm text-white/75 leading-relaxed max-w-md">
                                    {{ $phase['desc'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================
         4. PRE-FOOTER CINEMATIC CTA
        ======================================================== --}}
    <section class="relative bg-[#f5f5e9] px-3 sm:px-6 lg:px-8 pb-12">
        <div data-reveal class="max-w-[1440px] mx-auto rounded-[28px] sm:rounded-[44px] bg-[#0d1118] text-white px-6 sm:px-14 lg:px-18 py-12 sm:py-18 lg:py-22 relative overflow-hidden shadow-2xl min-h-[380px] sm:min-h-[440px] flex flex-col justify-between">
            <img src="{{ asset('images/editorial/hero-backdrop.jpg') }}" alt="Démarrer un projet" class="absolute inset-0 w-full h-full object-cover object-center">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/85 via-[#0d1118]/45 to-[#0d1118]/50 pointer-events-none"></div>

            <div class="relative z-10">
                <span class="inline-block px-3.5 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/20 text-xs font-medium text-white">
                    Échange découverte gratuit · 30 min
                </span>
            </div>

            <div class="relative z-10 mt-10 max-w-2xl">
                <h2 class="text-2xl sm:text-5xl font-semibold tracking-[-0.035em] leading-[1.08] text-white">
                    Parlons de vos enjeux et définissons le bon dispositif.
                </h2>
                <div class="mt-7 sm:mt-8 flex flex-wrap items-center gap-4">
                    <a href="{{ route('contact') }}" class="group inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full bg-white hover:bg-[#2563eb] text-[#1c1c1c] hover:text-white text-xs sm:text-sm font-semibold shadow-xl transition-all">
                        <span>Planifier un échange</span>
                        <x-icon-arrow direction="up-right" class="size-3.5" />
                    </a>
                    <a href="{{ route('case-studies.index') }}" class="group inline-flex items-center gap-2 px-5 py-3.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs sm:text-sm font-medium transition-colors">
                        <span>Voir les études de cas</span>
                        <x-icon-arrow direction="right" class="size-3.5" />
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
