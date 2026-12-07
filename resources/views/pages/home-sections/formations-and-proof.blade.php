{{-- ========================================================
     5. KORA ACCENT BLOCK (FORMATIONS) + TESTIMONIALS + UNIFIED METRICS + FOUNDER BAR
    ======================================================== --}}
<section class="relative bg-[#f5f5e9] py-14 sm:py-20 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1440px] mx-auto">
        {{-- Kora Signature Colored Rounded Container (Royal Blue #2563eb, Generous Kora Vertical Padding!) --}}
        <div data-reveal class="rounded-[36px] sm:rounded-[44px] bg-[#2563eb] text-white px-7 sm:px-14 lg:px-18 py-14 sm:py-20 lg:py-24 shadow-xl">
            <div class="flex items-center gap-2">
                <span class="font-display text-lg font-extrabold text-white">ZL.</span>
            </div>

            <h2 class="mt-4 text-3xl sm:text-5xl font-semibold tracking-[-0.035em] text-white leading-tight">
                Formations <span class="text-white/75 font-normal">&amp; ressources vidéo.</span>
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
                            <p class="text-sm font-semibold truncate">Dossiers &amp; Articles Premium</p>
                            <p class="text-xs text-white/75 group-hover:text-[#616161] truncate">Analyses approfondies SEO, Laravel &amp; IA</p>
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
                <div class="md:col-span-5 rounded-[22px] overflow-hidden h-[230px] sm:h-[265px] bg-[#0d1118] shadow-lg">
                    <img src="{{ asset('images/mockups/hellosem.png') }}" alt="Formations & écosystème Zayn LONDJI" class="w-full h-full object-cover object-top">
                </div>
                <div class="md:col-span-7 md:pl-4">
                    <h3 class="text-2xl sm:text-3xl font-semibold text-white tracking-tight">Accéder au catalogue complet.</h3>
                    <p class="mt-2.5 text-sm text-white/85 leading-relaxed max-w-md">
                        Des formations vidéo concrètes et des architectures réelles pour maîtriser le SEO, les workflows IA/MCP et le Motion Design.
                    </p>
                    <a href="{{ route('courses.index') }}" class="mt-6 inline-flex items-center gap-2.5 px-6 py-3 rounded-full bg-[#1c1c1c] hover:bg-black text-white text-xs font-semibold shadow-lg transition-all hover:scale-[1.02]">
                        <span>Voir les formations</span>
                        <span class="size-1.5 rounded-full bg-white"></span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ========================================================
             KORA TESTIMONIALS + UNIFIED METRICS CARD + FOUNDER CTA BAR
            ======================================================== --}}
        <div class="mt-24 sm:mt-28">
            <h2 data-reveal class="text-4xl sm:text-5xl font-semibold tracking-[-0.035em] text-[#242424]">
                Retours clients<span class="text-[#2563eb]">.</span>
            </h2>

            {{-- Featured Photographic Spotlight Testimonial (Exact Kora Tall Proportions) --}}
            <div data-reveal class="mt-10 rounded-[34px] overflow-hidden relative min-h-[480px] sm:min-h-[540px] lg:min-h-[580px] p-8 sm:p-12 lg:p-16 flex flex-col lg:flex-row items-start lg:items-end justify-between gap-8 shadow-xl bg-[#0d1118]">
                <img src="{{ asset('images/editorial/studio-backdrop.jpg') }}" alt="Témoignage client" class="absolute inset-0 w-full h-full object-cover brightness-[0.65]">
                <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/30 to-black/45 pointer-events-none"></div>

                <div class="relative z-10 max-w-[470px] rounded-[24px] bg-black/55 backdrop-blur-md border border-white/15 p-7 sm:p-9 text-white my-auto">
                    <p class="text-lg sm:text-[1.35rem] font-semibold leading-snug">
                        « Notre croissance marketing a franchi un cap décisif sur l’ensemble de nos filiales. »
                    </p>
                    <p class="mt-3.5 text-xs sm:text-[13.5px] text-white/75 leading-relaxed">
                        Coordonner et piloter la stratégie digitale de DRILCON GROUP, DRILCON AQUA &amp; DRILCON HOME avec une constance remarquable a été un formidable accélérateur pour notre visibilité et notre business.
                    </p>
                    <div class="mt-6 pt-5 border-t border-white/15 flex items-center gap-3">
                        <span class="size-9 rounded-full bg-[#2563eb] text-white text-xs font-bold flex items-center justify-center">AF</span>
                        <div>
                            <p class="text-xs font-semibold text-white">Arole Fogue</p>
                            <p class="text-[11px] text-white/65">Founder &amp; CEO · DRILCON GROUP</p>
                        </div>
                    </div>
                </div>

                <div class="relative z-10 text-left lg:text-right text-white">
                    <p class="text-5xl sm:text-6xl font-semibold tracking-tight leading-none">
                        4.9<span class="text-[#60a5fa] text-3xl align-top">·</span><span class="text-2xl text-white/60 font-normal">/5</span>
                    </p>
                    <p class="mt-2 text-xs text-white/75">Satisfaction sur nos missions &amp; accompagnements</p>
                </div>
            </div>

            {{-- 3 Crisp White Testimonial Cards (Real HelloSEM Client Testimonials!) --}}
            <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-5">
                @php
                    $reviews = [
                        ['quote' => '« Il a su capter l’essence de mon expertise juridique pour la transposer efficacement en ligne. Grâce au personal branding, aux contenus et au site web, je touche une clientèle hautement qualifiée. »', 'name' => 'Marius Feudjio', 'org' => 'Business Lawyer · Recovery & Litigation', 'tag' => 'MF'],
                        ['quote' => '« Entre la structuration de nos processus, la clarté de nos tableaux de données et la performance de notre nouveau site web, nos équipes gagnent un temps précieux chaque jour. »', 'name' => 'Zagari Gantar Kongnu', 'org' => 'PDG · OGTI Safety Center', 'tag' => 'OGTI'],
                        ['quote' => '« S’entourer d’un partenaire qui comprend vraiment les enjeux de notre marché et coordonne stratégie, visibilité et outils sur plusieurs filiales fait toute la différence. »', 'name' => 'Arole Fogue', 'org' => 'Founder & CEO · Drilcon Group', 'tag' => 'Drilcon'],
                    ];
                @endphp
                @foreach ($reviews as $i => $rev)
                    <div data-reveal data-reveal-delay="{{ $i * 80 }}" class="bg-white rounded-[26px] p-8 sm:p-9 border border-black/[0.06] shadow-xs flex flex-col justify-between min-h-[260px]">
                        <div>
                            <div class="flex items-center justify-between mb-5">
                                <div class="flex items-center gap-1">
                                    @for ($s = 0; $s < 5; $s++)
                                        <span class="size-1.5 rounded-full bg-[#2563eb]"></span>
                                    @endfor
                                </div>
                                <span class="size-7 rounded-full bg-[#f5f5e9] text-[#242424] flex items-center justify-center text-xs font-semibold">+</span>
                            </div>
                            <p class="text-sm text-[#404040] leading-relaxed">{{ $rev['quote'] }}</p>
                        </div>
                        <div class="mt-7 pt-4 border-t border-black/[0.05] flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <span class="size-8 rounded-full bg-[#f5f5e9] text-[#242424] text-[10px] font-bold flex items-center justify-center">{{ mb_substr($rev['tag'], 0, 2) }}</span>
                                <div>
                                    <p class="text-xs font-semibold text-[#242424]">{{ $rev['name'] }}</p>
                                    <p class="text-[11px] text-[#737373]">{{ $rev['org'] }}</p>
                                </div>
                            </div>
                            <span class="font-display text-xs font-bold text-[#242424]/45">{{ $rev['tag'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Exact Kora Single Unified Metrics Bar with Vertical Dividers & Icon Badges --}}
            <div data-reveal class="mt-6 rounded-[28px] bg-[#f7f7ed] border border-black/[0.06] grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-black/[0.06]">
                <div class="p-7 sm:p-9">
                    <span class="inline-flex size-9 rounded-xl bg-white border border-black/[0.06] text-[#2563eb] items-center justify-center mb-6 shadow-2xs">
                        <x-icon-arrow direction="up-right" class="size-4" />
                    </span>
                    <p class="text-4xl sm:text-5xl font-semibold tracking-tight text-[#242424]">+210<span class="text-[#2563eb]">%</span></p>
                    <p class="mt-2 text-xs text-[#616161] leading-relaxed">Croissance organique constatée sur des projets SEO clés.</p>
                </div>
                <div class="p-7 sm:p-9">
                    <span class="inline-flex size-9 rounded-xl bg-white border border-black/[0.06] text-[#2563eb] items-center justify-center text-xs font-bold mb-6 shadow-2xs">%</span>
                    <p class="text-4xl sm:text-5xl font-semibold tracking-tight text-[#242424]">100<span class="text-[#2563eb]">%</span></p>
                    <p class="mt-2 text-xs text-[#616161] leading-relaxed">Prise en charge de A à Z : marque, site, SEO/SEA et outils.</p>
                </div>
                <div class="p-7 sm:p-9">
                    <span class="inline-flex size-9 rounded-xl bg-white border border-black/[0.06] text-[#2563eb] items-center justify-center text-xs font-bold mb-6 shadow-2xs">⚡</span>
                    <p class="text-4xl sm:text-5xl font-semibold tracking-tight text-[#242424]">3<span class="text-[#2563eb]">x</span></p>
                    <p class="mt-2 text-xs text-[#616161] leading-relaxed">Gain de fluidité opérationnelle via outils Laravel &amp; IA.</p>
                </div>
                <div class="p-7 sm:p-9">
                    <span class="inline-flex size-9 rounded-xl bg-white border border-black/[0.06] text-[#2563eb] items-center justify-center text-xs font-bold mb-6 shadow-2xs">★</span>
                    <p class="text-4xl sm:text-5xl font-semibold tracking-tight text-[#242424]">15<span class="text-[#2563eb]">+</span></p>
                    <p class="mt-2 text-xs text-[#616161] leading-relaxed">Plateformes, sites et systèmes déployés en production.</p>
                </div>
            </div>

            {{-- Exact Kora Inline Founder CTA Bar --}}
            <div data-reveal class="mt-5 rounded-[28px] bg-white border border-black/[0.06] px-7 py-6 sm:px-9 sm:py-7 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 shadow-xs">
                <div class="lg:w-[240px] shrink-0">
                    <span class="font-display text-lg font-extrabold text-[#242424]">ZL<span class="text-[#2563eb]">.</span></span>
                    <p class="mt-1.5 text-xs text-[#616161] leading-relaxed">Des dispositifs pensés pour créer des résultats durables.</p>
                </div>

                <div class="flex-1">
                    <p class="text-sm sm:text-base font-semibold text-[#242424] leading-snug">
                        « J’accompagne personnellement chaque projet clé. Voyons ensemble ce qui aura le plus d’impact pour votre organisation. »
                    </p>
                    <div class="mt-3 flex items-center gap-2.5">
                        <span class="size-7 rounded-full bg-[#0d1118] text-white text-[10px] font-bold flex items-center justify-center">ZL</span>
                        <div>
                            <p class="text-xs font-semibold text-[#242424]">Zayn LONDJI</p>
                            <p class="text-[10px] text-[#737373]">Stratège Digital · Fondateur Hello SEM &amp; SEM Hosting</p>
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
