@extends('layouts.app')

@section('title', \App\Models\SiteSetting::get('seo_page_about_title'))
@section('meta_description', \App\Models\SiteSetting::get('seo_page_about_description'))

@push('json_ld')
    @php $seo = app(\App\Services\SeoService::class); @endphp
    <script type="application/ld+json">{!! json_encode($seo->breadcrumbJsonLd([['name' => 'Accueil', 'url' => $seo->baseUrl().'/'], ['name' => 'À propos', 'url' => route('about')]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @php
        $heroWords = ['Relier', 'stratégie,', 'systèmes', 'et', 'exécution', 'terrain.'];
    @endphp

    {{-- ========================================================
         1. KORA DARK ROUNDED EDITORIAL HERO
        ======================================================== --}}
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1560px] mx-auto rounded-[28px] sm:rounded-[40px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-36 pb-12 sm:pb-16 shadow-xl">
            <img src="{{ asset('images/editorial/hero-backdrop.webp') }}" alt="Zayn LONDJI" width="1400" height="788" fetchpriority="high" decoding="async" class="absolute inset-0 w-full h-full object-cover object-center opacity-80">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/92 via-[#0d1118]/68 to-[#0d1118]/45 pointer-events-none"></div>

            <div class="relative z-10 max-w-4xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-[11px] sm:text-xs font-medium text-white/90 mb-6 sm:mb-7">
                    <span class="size-2 rounded-full bg-[#2563eb]"></span>
                    <span>À propos · Zayn LONDJI</span>
                </span>

                <h1 class="text-[clamp(2.1rem,5vw,4.8rem)] font-semibold leading-[1.06] tracking-[-0.035em] text-white text-balance">
                    @foreach ($heroWords as $i => $word)
                        <span class="hero-word mr-[0.22em]" style="animation-delay: {{ 100 + ($i * 55) }}ms">{{ $word }}</span>
                    @endforeach
                </h1>

                <p class="hero-word mt-5 sm:mt-6 text-sm sm:text-lg text-white/80 leading-relaxed max-w-2xl" style="animation-delay: 520ms">
                    Je conçois et pilote des écosystèmes digitaux complets pour les dirigeants, cabinets et organisations — avec une obsession simple : la clarté, l’utilité et l’impact durable.
                </p>
            </div>
        </div>
    </section>

    {{-- ========================================================
         2. STORY + ENTREPRENEURIAL ECOSYSTEM BENTO
        ======================================================== --}}
    <section class="py-16 sm:py-24 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]">
        <div class="max-w-[1440px] mx-auto">
            <div data-reveal class="rounded-[30px] sm:rounded-[42px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-5 shadow-md grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                {{-- Left Editorial Story --}}
                <div class="lg:col-span-7 rounded-[24px] sm:rounded-[32px] bg-white border border-black/[0.04] p-7 sm:p-12 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-[0.18em] text-[#2563eb]">Posture &amp; Parcours</span>
                        <h2 class="mt-4 text-2xl sm:text-4xl font-semibold tracking-[-0.03em] text-[#242424] leading-tight">
                            La technique n’a de valeur que lorsqu’elle sert une stratégie lisible.
                        </h2>

                        <div class="mt-6 space-y-4 text-sm sm:text-base text-[#525252] leading-[1.8]">
                            <p>
                                Au fil des années, j’ai accompagné des projets très variés : lancement complet d’un cabinet juridique de zéro, pilotage multi-filiales pour un groupe industriel, déploiement d’un ERP métier sur mesure, accélération SEO et campagnes SEA.
                            </p>
                            <p>
                                Ce parcours m’a appris une chose : les organisations ne manquent pas d’outils, elles manquent de <strong class="text-[#242424] font-semibold">cohérence</strong>. Quand la marque, le site, le référencement, la donnée et les automatisations travaillent dans la même direction, les résultats deviennent prévisibles.
                            </p>
                            <p>
                                Aujourd’hui, je partage également cette expérience terrain à travers des dossiers d’analyse et des formations vidéo conçues pour rendre les équipes autonomes.
                            </p>
                        </div>
                    </div>

                    <div class="mt-10 pt-6 border-t border-black/[0.06] flex flex-wrap items-center gap-3">
                        <a href="{{ route('case-studies.index') }}" class="group inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors">
                            <span>Voir les réalisations</span>
                            <x-icon-arrow direction="up-right" class="size-3.5" />
                        </a>
                        <a href="{{ route('services') }}" class="group inline-flex items-center gap-2 px-5 py-3 rounded-full bg-[#f5f5e9] hover:bg-black/5 text-[#242424] text-xs font-semibold transition-colors">
                            <span>Découvrir les services</span>
                            <x-icon-arrow direction="right" class="size-3.5" />
                        </a>
                    </div>
                </div>

                {{-- Right Collaborations & Ecosystem --}}
                <div class="lg:col-span-5 flex flex-col gap-5">
                    <div class="rounded-[24px] sm:rounded-[30px] bg-[#1c1c1c] text-white p-7 sm:p-9 flex-1 flex flex-col justify-between">
                        <div>
                            <span class="text-[11px] uppercase tracking-[0.18em] text-[#60a5fa] font-semibold">Collaborations &amp; Écosystème</span>
                            <h3 class="mt-3 text-xl sm:text-2xl font-semibold leading-snug">
                                Des collaborations concrètes autour de la croissance et des infrastructures web.
                            </h3>
                            <p class="mt-3 text-xs sm:text-sm text-white/70 leading-relaxed">
                                En complément de mes accompagnements directs, j’interviens sur des projets structurants avec deux acteurs spécialisés.
                            </p>
                        </div>

                        <div class="mt-7 space-y-4">
                            <a href="{{ route('case-studies.show', 'hello-sem-sites-web-seo-campagnes-publicitaires') }}" class="rounded-[20px] bg-white/[0.06] hover:bg-white/[0.1] border border-white/10 p-4 flex items-center gap-4 transition-colors">
                                <div class="size-16 rounded-2xl overflow-hidden bg-black shrink-0 border border-white/10">
                                    <img src="{{ asset('images/mockups/hellosem.webp') }}" alt="Hello SEM" width="1400" height="8914" loading="lazy" decoding="async" class="w-full h-full object-cover object-top">
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-white">Hello SEM</p>
                                    <p class="text-xs text-white/65 leading-snug mt-0.5">Conception de sites web clients, référencement SEO, campagnes Google Ads &amp; Meta Ads et automatisations.</p>
                                </div>
                            </a>

                            <a href="{{ route('case-studies.show', 'sem-hosting-infrastructure-hebergement-web') }}" class="rounded-[20px] bg-white/[0.06] hover:bg-white/[0.1] border border-white/10 p-4 flex items-center gap-4 transition-colors">
                                <div class="size-16 rounded-2xl overflow-hidden bg-black shrink-0 border border-white/10">
                                    <img src="{{ asset('images/mockups/sem-hosting.webp') }}" alt="SEM Hosting" width="1400" height="7676" loading="lazy" decoding="async" class="w-full h-full object-cover object-top">
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-white">SEM Hosting</p>
                                    <p class="text-xs text-white/65 leading-snug mt-0.5">Identité digitale, positionnement produit et plateforme dédiée à l’hébergement web.</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================
         3. CURATED EXECUTIVE MILESTONES & CREDENTIALS
        ======================================================== --}}
    <section class="py-10 sm:py-16 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]">
        <div class="max-w-[1440px] mx-auto">
            <div data-reveal class="max-w-2xl mb-10 sm:mb-12">
                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-[#2563eb]">Parcours &amp; Engagements</span>
                <h2 class="mt-3 text-3xl sm:text-5xl font-semibold tracking-[-0.035em] text-[#242424]">
                    Des responsabilités terrain, en Afrique comme à l’international<span class="text-[#2563eb]">.</span>
                </h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                {{-- Left: Key Roles & Collaborations (8 cols) --}}
                <div data-reveal class="lg:col-span-8 rounded-[30px] sm:rounded-[36px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 sm:p-4">
                    <div class="rounded-[24px] sm:rounded-[28px] bg-white border border-black/[0.04] p-7 sm:p-10 divide-y divide-black/[0.06]">
                        <div class="pb-6">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-lg sm:text-xl font-semibold text-[#242424]">Stratégie Marketing &amp; Systèmes · DRILCON GROUP</h3>
                                <span class="px-3 py-1 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-[11px] font-semibold">Multi-filiales &amp; ERP</span>
                            </div>
                            <p class="mt-2.5 text-sm text-[#616161] leading-relaxed">
                                Coordination de la stratégie marketing de A à Z sur les filiales (<strong class="text-[#242424]">DRILCON GROUP</strong>, <strong class="text-[#242424]">DRILCON AQUA</strong>, <strong class="text-[#242424]">DRILCON HOME</strong>) : site web corporate, référencement SEO, campagnes Google Ads &amp; Meta Ads, et développement d’un ERP/CRM métier BTP sur mesure (clients, chantiers, encaissements, dépenses, avances).
                            </p>
                        </div>

                        <div class="py-6">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-lg sm:text-xl font-semibold text-[#242424]">Missions Internationales &amp; Conseil</h3>
                                <span class="px-3 py-1 rounded-full bg-[#f5f5e9] text-[#242424] text-[11px] font-semibold">Europe &amp; Afrique</span>
                            </div>
                            <p class="mt-2.5 text-sm text-[#616161] leading-relaxed">
                                Accompagnement de structures comme <strong class="text-[#242424]">Mixxit (Portugal)</strong> — reprise et refonte sous WordPress / Elementor, connexion du site web aux outils Zoho et tracking GTM/GA4 — ainsi qu’<strong class="text-[#242424]">OGTI Safety Center</strong> (site web, SEO 1re position Google sur plusieurs requêtes clés, campagnes publicitaires, tableaux de bord et automatisation).
                            </p>
                        </div>

                        <div class="pt-6">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-lg sm:text-xl font-semibold text-[#242424]">Chef de projets Web &amp; Systèmes · CUGIT Consulting</h3>
                                <span class="px-3 py-1 rounded-full bg-[#f5f5e9] text-[#242424] text-[11px] font-semibold">Drupal, ERP &amp; Automation</span>
                            </div>
                            <p class="mt-2.5 text-sm text-[#616161] leading-relaxed">
                                Pilotage de refontes sous Drupal, audits de sites B2B et mise en place de solutions métiers open source (ERP Dolibarr/Odoo, GED Alfresco, Marketing Automation Mautic).
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Right: Academic Base, Certifications & Teaching (4 cols) --}}
                <div data-reveal data-reveal-delay="100" class="lg:col-span-4 rounded-[30px] sm:rounded-[36px] bg-[#1c1c1c] text-white p-7 sm:p-9 flex flex-col justify-between">
                    <div>
                        <span class="text-[11px] uppercase tracking-[0.18em] text-[#60a5fa] font-semibold">Socle &amp; Transmission</span>
                        <h3 class="mt-3 text-xl sm:text-2xl font-semibold leading-snug">
                            Double culture ingénierie logicielle &amp; marketing.
                        </h3>

                        <ul class="mt-7 space-y-4 text-sm text-white/80">
                            <li class="pb-4 border-b border-white/10">
                                <p class="font-semibold text-white">Licence Pro en Génie Logiciel</p>
                                <p class="text-xs text-white/55 mt-0.5">Institut de Management et de l’Entrepreneuriat</p>
                            </li>
                            <li class="pb-4 border-b border-white/10">
                                <p class="font-semibold text-white">Certifications Marketing &amp; Agile</p>
                                <p class="text-xs text-white/55 mt-0.5">Meta Digital Marketing (Blueprint) · Scrum Foundation (CertiProf)</p>
                            </li>
                            <li>
                                <p class="font-semibold text-white">Formateur &amp; Intervenant</p>
                                <p class="text-xs text-white/55 mt-0.5">Séminaires et ateliers WordPress, Drupal, Meta Ads et outils digitaux (en ligne &amp; en présentiel).</p>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-8 pt-6 border-t border-white/10 text-xs text-white/60">
                        Basé à Yaoundé · Collaborations en présentiel et à distance à l’international.
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================
         4. THREE OPERATING PRINCIPLES
        ======================================================== --}}
    <section class="py-12 sm:py-20 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]">
        <div class="max-w-[1440px] mx-auto">
            <div data-reveal class="max-w-2xl mb-10 sm:mb-12">
                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-[#2563eb]">Principes</span>
                <h2 class="mt-3 text-3xl sm:text-5xl font-semibold tracking-[-0.035em] text-[#242424]">
                    Trois exigences sur chaque mission<span class="text-[#2563eb]">.</span>
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
                <div data-reveal class="rounded-[30px] bg-[#f7f7ed] border border-black/[0.06] p-3.5">
                    <div class="rounded-[24px] bg-white p-7 sm:p-9 h-full">
                        <span class="inline-flex size-10 rounded-2xl bg-[#2563eb]/10 text-[#2563eb] items-center justify-center font-display font-bold text-sm">01</span>
                        <h3 class="mt-5 text-xl font-semibold text-[#242424]">Clarté avant complexité</h3>
                        <p class="mt-3 text-sm text-[#616161] leading-relaxed">
                            Pas de jargon inutile ni d’usines à gaz. Chaque choix technique ou marketing doit répondre à un objectif concret et compréhensible.
                        </p>
                    </div>
                </div>

                <div data-reveal data-reveal-delay="80" class="rounded-[30px] bg-[#f7f7ed] border border-black/[0.06] p-3.5">
                    <div class="rounded-[24px] bg-white p-7 sm:p-9 h-full">
                        <span class="inline-flex size-10 rounded-2xl bg-[#2563eb]/10 text-[#2563eb] items-center justify-center font-display font-bold text-sm">02</span>
                        <h3 class="mt-5 text-xl font-semibold text-[#242424]">Exécution de bout en bout</h3>
                        <p class="mt-3 text-sm text-[#616161] leading-relaxed">
                            Relier la réflexion stratégique, le développement WordPress / Laravel, le SEO/SEA, l’automatisation et la vidéo pour éviter les pertes entre silos.
                        </p>
                    </div>
                </div>

                <div data-reveal data-reveal-delay="160" class="rounded-[30px] bg-[#f7f7ed] border border-black/[0.06] p-3.5">
                    <div class="rounded-[24px] bg-white p-7 sm:p-9 h-full">
                        <span class="inline-flex size-10 rounded-2xl bg-[#2563eb]/10 text-[#2563eb] items-center justify-center font-display font-bold text-sm">03</span>
                        <h3 class="mt-5 text-xl font-semibold text-[#242424]">Autonomie durable</h3>
                        <p class="mt-3 text-sm text-[#616161] leading-relaxed">
                            Vous restez propriétaire de vos sites, de vos outils, de vos données et de vos comptes publicitaires — avec la formation nécessaire pour avancer sereinement.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================
         4. PRE-FOOTER CTA
        ======================================================== --}}
    <section class="relative bg-[#f5f5e9] px-3 sm:px-6 lg:px-8 pb-12 pt-6">
        <div data-reveal class="max-w-[1440px] mx-auto rounded-[28px] sm:rounded-[44px] bg-[#0d1118] text-white px-6 sm:px-14 lg:px-18 py-12 sm:py-18 relative overflow-hidden shadow-2xl">
            <img src="{{ asset('images/editorial/hero-backdrop.webp') }}" alt="Contact Zayn LONDJI" width="1400" height="788" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover object-center opacity-75">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/90 via-[#0d1118]/60 to-[#0d1118]/50 pointer-events-none"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-end justify-between gap-8">
                <div class="max-w-2xl">
                    <h2 class="text-2xl sm:text-4xl lg:text-5xl font-semibold tracking-[-0.035em] leading-[1.08]">
                        Envie d’échanger sur votre organisation ou un projet à venir ?
                    </h2>
                    <p class="mt-4 text-sm sm:text-base text-white/75">
                        Un échange simple de 30 minutes suffit souvent pour clarifier les meilleures prochaines étapes.
                    </p>
                </div>
                <a href="{{ route('contact') }}" class="group inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-full bg-white hover:bg-[#2563eb] text-[#1c1c1c] hover:text-white text-xs sm:text-sm font-semibold shadow-xl transition-all shrink-0">
                    <span>Prendre contact</span>
                    <x-icon-arrow direction="up-right" class="size-3.5" />
                </a>
            </div>
        </div>
    </section>
@endsection
