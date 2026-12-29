{{-- ========================================================
     5. KORA ACCENT BLOCK (FORMATIONS) + TESTIMONIALS + UNIFIED METRICS + FOUNDER BAR
    ======================================================== --}}
@php
    $site = $site ?? \App\Models\SiteSetting::allKeyed();
    $showFormations = filter_var($site['home_show_formations'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $showTestimonials = filter_var($site['home_show_testimonials'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $zaynQuote = $site['home_zayn_quote'] ?? 'Je prends le temps de comprendre votre activité et vos objectifs avant de recommander la moindre solution. Voyons ensemble les leviers qui auront le plus d’impact pour vous.';
@endphp
<section class="relative bg-[#f5f5e9] py-20 sm:py-28 px-6 sm:px-8 lg:px-12">
    <div class="max-w-[1440px] mx-auto">
        @if ($showFormations && $featuredCourses->isNotEmpty())
        {{-- Kora Signature Colored Rounded Container (Royal Blue #2563eb, Generous Kora Vertical Padding!) --}}
        <div data-reveal data-vanta-dots="blue" class="relative isolate overflow-hidden rounded-[36px] sm:rounded-[44px] bg-[#2563eb] text-white px-7 sm:px-14 lg:px-18 py-14 sm:py-20 lg:py-24 shadow-xl">
            <div class="relative z-[1]">
            <div class="flex items-center gap-2">
                <span class="font-display text-lg font-extrabold text-white">ZL.</span>
            </div>

            <h2 class="mt-4 text-3xl sm:text-5xl font-semibold tracking-[-0.035em] text-white leading-tight">
                Formations <span class="text-white/75 font-normal">pour agir concrètement.</span>
            </h2>

            {{-- Exact Kora 2-Column Divider Rows that morph into Crisp White Pills on Hover --}}
            <div class="mt-12 grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">
                @foreach ($featuredCourses as $index => $course)
                    <a href="{{ route('courses.show', $course) }}" class="group flex items-center justify-between gap-4 px-4 py-4 rounded-full border-b border-white/20 hover:border-transparent hover:bg-white text-white hover:text-[#242424] transition-all duration-300">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <span class="size-10 rounded-full bg-white/15 group-hover:bg-[#0d1118] group-hover:text-white flex items-center justify-center font-display font-bold text-xs shrink-0 transition-colors">
                                0{{ $index + 1 }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold truncate">{{ $course->title }}</p>
                                <p class="text-xs text-white/75 group-hover:text-[#616161] truncate">{{ $course->duration_label }} · {{ $course->formattedPrice() }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <span class="text-[11px] font-mono text-white/60 group-hover:text-[#9c9c9c]">0{{ $index + 1 }}</span>
                            <span class="size-8 rounded-full bg-white text-[#242424] group-hover:bg-[#1c1c1c] group-hover:text-white flex items-center justify-center text-sm font-semibold shadow-xs transition-colors">+</span>
                        </div>
                    </a>
                @endforeach

                <a href="{{ route('blog.index') }}" class="group flex items-center justify-between gap-4 px-4 py-4 rounded-full border-b border-white/20 hover:border-transparent hover:bg-white text-white hover:text-[#242424] transition-all duration-300">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <span class="size-10 rounded-full bg-white/15 group-hover:bg-[#0d1118] group-hover:text-white flex items-center justify-center font-display font-bold text-xs shrink-0 transition-colors">
                            04
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold truncate">Dossiers &amp; Analyses Terrain</p>
                            <p class="text-xs text-white/75 group-hover:text-[#616161] truncate">Guides pratiques SEO, Ads, Laravel &amp; IA</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="text-[11px] font-mono text-white/60 group-hover:text-[#9c9c9c]">04</span>
                        <span class="size-8 rounded-full bg-white text-[#242424] group-hover:bg-[#1c1c1c] group-hover:text-white flex items-center justify-center text-sm font-semibold shadow-xs transition-colors">+</span>
                    </div>
                </a>
            </div>

            {{-- Exact Kora Bottom Inset Card with Real Visual Left + Copy & Dark Pill Right --}}
            <div class="mt-16 rounded-[30px] bg-white/10 backdrop-blur-sm border border-white/15 p-6 sm:p-10 grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
                <div class="md:col-span-5 relative rounded-[22px] overflow-hidden h-[220px] sm:h-[260px] md:h-[270px] lg:h-[300px] bg-[#eaf0f6] shadow-lg">
                    <img src="{{ asset('images/editorial/formations-studio.webp') }}" alt="Studio de formation digitale minimaliste" width="1344" height="756" loading="lazy" decoding="async" class="w-full h-full object-cover object-center">
                </div>
                <div class="md:col-span-7 md:pl-4">
                    <h3 class="text-2xl sm:text-3xl font-semibold text-white tracking-tight">Accéder au catalogue complet.</h3>
                    <p class="mt-2.5 text-sm text-white/85 leading-relaxed max-w-md">
                        Formez-vous ou formez vos équipes au référencement Google (SEO), aux campagnes publicitaires et aux automatisations IA.
                    </p>
                    <a href="{{ route('courses.index') }}" class="mt-6 inline-flex items-center gap-2.5 px-6 py-3 rounded-full bg-[#1c1c1c] hover:bg-black text-white text-xs font-semibold shadow-lg transition-all hover:scale-[1.02]">
                        <span>Voir les formations</span>
                        <span class="size-1.5 rounded-full bg-white"></span>
                    </a>
                </div>
            </div>
            </div>
        </div>
        @endif

        {{-- ========================================================
             KORA TESTIMONIALS + DIAGNOSTIC STRIP + FOUNDER CTA BAR
            ======================================================== --}}
        <div class="{{ $showFormations && $featuredCourses->isNotEmpty() ? 'mt-24 sm:mt-28' : '' }}">
            @if ($showTestimonials)
            <h2 data-reveal class="text-4xl sm:text-5xl font-semibold tracking-[-0.035em] text-[#242424]">
                Retours clients<span class="text-[#2563eb]">.</span>
            </h2>

            {{-- Featured Architectural Spotlight Testimonial (Exact Kora Tall Proportions) --}}
            <div data-reveal class="mt-10 rounded-[34px] overflow-hidden relative min-h-[480px] sm:min-h-[540px] lg:min-h-[580px] p-8 sm:p-12 lg:p-16 flex flex-col lg:flex-row items-start lg:items-end justify-between gap-8 shadow-xl bg-[#0d1118]">
                <img src="{{ asset('images/editorial/testimonial-backdrop.webp') }}" alt="" aria-hidden="true" width="1344" height="756" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover object-center">
                <div class="absolute inset-0 bg-black/35 pointer-events-none"></div>

                <div class="relative z-10 max-w-[470px] rounded-[24px] bg-black/55 backdrop-blur-md border border-white/15 p-7 sm:p-9 text-white my-auto">
                    <p class="text-lg sm:text-[1.35rem] font-semibold leading-snug">
                        « S’entourer d’un partenaire qui comprend vraiment les enjeux de notre marché et coordonne stratégie, visibilité et outils sur plusieurs filiales fait toute la différence. »
                    </p>
                    <p class="mt-3.5 text-xs sm:text-[13.5px] text-white/75 leading-relaxed">
                        Stratégie marketing multi-filiales, campagnes publicitaires, SEO et ERP métier pour DRILCON GROUP, DRILCON AQUA et DRILCON HOME.
                    </p>
                    <div class="mt-6 pt-5 border-t border-white/15 flex items-center gap-3">
                        <img src="{{ asset('images/people/arole-fogue.webp') }}" alt="" width="600" height="600" loading="lazy" decoding="async" class="size-9 rounded-full object-cover object-top border border-white/30">
                        <div>
                            <p class="text-xs font-semibold text-white">Arole Fogue</p>
                            <p class="text-[11px] text-white/65">Founder &amp; CEO · DRILCON GROUP</p>
                        </div>
                    </div>
                </div>

                <div class="relative z-10 text-left lg:text-right text-white">
                    <p class="text-2xl sm:text-3xl font-semibold tracking-tight leading-tight">Des projets concrets,<br>des relations durables.</p>
                    <p class="mt-2 text-xs text-white/75">Visibilité, sites web et outils adaptés à chaque activité.</p>
                </div>
            </div>

            {{-- 3 Crisp White Testimonial Cards (Real HelloSEM Client Testimonials!) --}}
            <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-5">
                @php
                    $reviews = [
                        ['quote' => '« Il a su capter l’essence de mon expertise juridique pour la transposer efficacement en ligne. Grâce au personal branding, aux contenus et au site web, je touche une clientèle hautement qualifiée. »', 'name' => 'Marius Feudjio', 'org' => 'Avocat d’affaires', 'image' => 'images/people/marius-feudjio-headshot.webp', 'initials' => 'MF'],
                        ['quote' => '« Entre la structuration de nos processus, la clarté de nos tableaux de données et la performance de notre nouveau site web, nos équipes gagnent un temps précieux chaque jour. »', 'name' => 'Zagari Gantar Kongnu', 'org' => 'Dirigeant · OGTI Safety Center', 'image' => null, 'initials' => 'ZG'],
                        ['quote' => '« Grâce à l’accompagnement, NGK Hotel Apartment est aujourd’hui plus visible auprès des voyageurs. Ils trouvent plus facilement les informations sur l’établissement et peuvent préparer leur séjour en toute confiance. »', 'name' => 'Aîcha', 'org' => 'Directrice · NGK Hotel Apartment', 'image' => null, 'initials' => 'A'],
                    ];
                @endphp
                @foreach ($reviews as $i => $rev)
                    <div data-reveal data-reveal-delay="{{ $i * 80 }}" class="bg-white rounded-[26px] p-8 sm:p-9 border border-black/[0.06] shadow-xs flex flex-col justify-between min-h-[260px]">
                        <div>
                            <span class="block mb-3 text-4xl leading-none font-serif text-[#2563eb]" aria-hidden="true">“</span>
                            <p class="text-sm text-[#404040] leading-relaxed">{{ $rev['quote'] }}</p>
                        </div>
                        <div class="mt-7 pt-4 border-t border-black/[0.05] flex items-center justify-between">
                            <div class="flex min-w-0 items-center gap-3">
                                @if (!empty($rev['image']))
                                    @php $revImgDims = app(\App\Services\SeoService::class)->imageDimensions($rev['image']); @endphp
                                    <img src="{{ asset($rev['image']) }}" alt="" @if(!empty($revImgDims['width'])) width="{{ $revImgDims['width'] }}" height="{{ $revImgDims['height'] }}" @endif loading="lazy" decoding="async" class="size-10 shrink-0 rounded-full object-cover object-top border border-black/10">
                                @else
                                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-[#2563eb]/15 bg-[#2563eb]/10 font-display text-xs font-bold text-[#2563eb]" aria-hidden="true">{{ $rev['initials'] }}</span>
                                @endif
                                <div>
                                    <p class="text-xs font-semibold text-[#242424]">{{ $rev['name'] }}</p>
                                    <p class="text-[11px] text-[#737373]">{{ $rev['org'] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @endif

            {{-- Situation-based diagnostic strip guiding visitors to the right service --}}
            <div data-reveal class="mt-14 sm:mt-20">
                <div class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Diagnostic rapide</span>
                        <h3 class="mt-2 text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#242424]">
                            Dans quelle situation êtes-vous aujourd’hui ?
                        </h3>
                    </div>
                    <p class="text-xs sm:text-sm text-[#616161] max-w-sm">
                        Sélectionnez votre priorité actuelle pour démarrer la discussion sur le bon levier.
                    </p>
                </div>

                @php
                    $situations = [
                        [
                            'num' => '1',
                            'title' => 'Manque de clients en ligne',
                            'desc' => 'Peu de demandes entrantes ou publicités peu rentables : structuration SEO, Google Ads et Meta Ads.',
                            'sujet' => 'SEO, SEA & Acquisition',
                        ],
                        [
                            'num' => '2',
                            'title' => 'Site à créer ou refondre',
                            'desc' => 'Un site vieillissant ou confus qui ne reflète plus votre sérieux : création ou refonte WordPress, Drupal ou sur mesure.',
                            'sujet' => 'Développement Web WordPress / Drupal',
                        ],
                        [
                            'num' => '3',
                            'title' => 'Gestion dispersée',
                            'desc' => 'Clients, chantiers, encaissements ou dépenses suivis entre Excel et WhatsApp : un ERP/CRM métier dédié.',
                            'sujet' => 'ERP & Outil métier Laravel',
                        ],
                        [
                            'num' => '4',
                            'title' => 'Trop de tâches manuelles',
                            'desc' => 'Formulaires déconnectés, relances oubliées ou rapports faits à la main : nous relions et automatisons vos outils.',
                            'sujet' => 'Automatisation, IA & Data',
                        ],
                    ];
                @endphp

                <div class="rounded-[32px] bg-[#f7f7ed] border border-black/[0.06] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 lg:divide-x divide-black/[0.06] overflow-hidden">
                    @foreach ($situations as $sit)
                        <a href="{{ route('contact', ['sujet' => $sit['sujet']]) }}" class="group p-8 sm:p-10 lg:p-11 flex flex-col justify-between hover:bg-white transition-colors">
                            <div>
                                <span class="inline-flex size-11 sm:size-12 rounded-2xl bg-white border border-black/[0.06] text-[#2563eb] items-center justify-center text-xl font-bold mb-6 shadow-2xs group-hover:bg-[#2563eb] group-hover:text-white transition-colors">
                                    {{ $sit['num'] }}
                                </span>
                                <p class="text-xl sm:text-2xl font-semibold tracking-tight text-[#242424] group-hover:text-[#2563eb] transition-colors">{{ $sit['title'] }}</p>
                                <p class="mt-3 text-sm text-[#616161] leading-relaxed">{{ $sit['desc'] }}</p>
                            </div>
                            <span class="mt-6 inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563eb]">
                                <span>C’est mon besoin</span>
                                <x-icon-arrow direction="up-right" class="size-3.5" />
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Exact Kora Inline Founder CTA Bar --}}
            <div data-reveal class="mt-12 sm:mt-16 rounded-[32px] bg-white border border-black/[0.06] px-8 py-10 sm:px-12 sm:py-14 lg:px-16 lg:py-16 grid grid-cols-1 lg:grid-cols-[minmax(340px,0.9fr)_minmax(0,1.7fr)_auto] items-start lg:items-center gap-8 lg:gap-14 shadow-xs">
                <div>
                    <span class="font-display text-lg font-extrabold text-[#242424]">ZL<span class="text-[#2563eb]">.</span></span>
                    <p class="mt-1.5 text-xs text-[#616161] leading-relaxed">Des dispositifs clairs, mesurables et pensés pour durer.</p>
                </div>

                <div>
                    <p class="text-base sm:text-xl font-semibold text-[#242424] leading-snug">
                        « {{ $zaynQuote }} »
                    </p>
                    <div class="mt-3 flex items-center gap-2.5">
                        <img src="{{ asset('images/people/zayn-londji.webp') }}" alt="Portrait illustré de Zayn LONDJI" width="896" height="1195" loading="lazy" decoding="async" class="size-8 rounded-full object-cover object-[center_38%] border border-black/10">
                        <div>
                            <p class="text-xs font-semibold text-[#242424]">Zayn LONDJI</p>
                            <p class="text-[10px] text-[#737373]">Stratège Digital · Acquisition, Web &amp; Systèmes</p>
                        </div>
                    </div>
                </div>

                <a href="{{ route('contact') }}" class="group inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#1c1c1c] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors shrink-0">
                    <span>Discuter d’un projet</span>
                    <x-icon-arrow direction="up-right" class="size-3.5" />
                </a>
            </div>
        </div>
    </div>
</section>
