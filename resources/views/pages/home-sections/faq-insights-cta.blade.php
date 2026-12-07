{{-- ========================================================
     8. KORA EXACT TABBED FAQ + CONTACT STRIP
    ======================================================== --}}
<section id="faq" class="relative bg-[#f5f5e9] py-20 sm:py-24 px-4 sm:px-6 lg:px-8"
         x-data="{
            tab: 'general',
            openIdx: 0,
            copied: false,
            copyEmail() {
                navigator.clipboard?.writeText('hello@zaynlondji.com');
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            },
            faqs: {
                general: [
                    { q: 'Avec quels types d’organisations travaillez-vous ?', a: 'J’accompagne aussi bien des indépendants et cabinets (juristes, consultants) que des PME, groupes industriels et institutions qui souhaitent structurer leur présence digitale, leur acquisition ou leurs outils internes.' },
                    { q: 'Quelle est la différence avec une agence classique ?', a: 'Vous échangez directement avec un interlocuteur senior qui maîtrise à la fois la stratégie (SEO, SEA, branding) et la technique (Laravel, WordPress, IA/MCP, Motion Design) — sans intermédiaires inutiles.' }
                ],
                accompagnement: [
                    { q: 'Comment se déroule un accompagnement A → Z ?', a: 'On commence par un diagnostic clair de votre contexte, puis on déploie de façon coordonnée votre marque, votre site, votre visibilité locale/SEO et vos campagnes — jusqu’à ce que le système tourne de façon autonome.' },
                    { q: 'Peut-on démarrer par un besoin précis (SEO, ERP ou Motion) ?', a: 'Oui. Chaque pilier peut être activé séparément tout en conservant une architecture cohérente et évolutive.' }
                ],
                ia: [
                    { q: 'À quoi servent vos automatisations IA & MCP ?', a: 'À supprimer les tâches répétitives concrètes : publication d’articles en 1 clic, qualification de leads, reporting automatisé et connexion directe entre vos agents IA et vos outils métier.' },
                    { q: 'Pourquoi choisir Laravel pour un outil métier ?', a: 'Laravel permet de bâtir rapidement un outil interne fiable, sécurisé et 100 % adapté à vos équipes — sans empiler des abonnements SaaS mal calibrés.' }
                ],
                formations: [
                    { q: 'Comment accéder aux formations et dossiers premium ?', a: 'Chaque formation et dossier premium dispose de sa page dédiée avec programme détaillé. Une fois l’accès débloqué, vos contenus restent disponibles dans votre espace.' }
                ]
            }
         }">
    <div class="max-w-[820px] mx-auto">
        <h2 data-reveal class="text-center text-5xl sm:text-6xl font-semibold tracking-[-0.04em] text-[#242424]">
            FAQ
        </h2>

        {{-- Exact Kora Soft Rounded FAQ Container --}}
        <div data-reveal class="mt-10 rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-5 sm:p-8 shadow-sm">
            {{-- Clean Tabs (Active = Solid Pill, Inactive = Plain Muted Text!) --}}
            <div class="flex flex-wrap items-center justify-center gap-3 sm:gap-5 mb-7">
                @foreach (['general' => 'Général', 'accompagnement' => 'Accompagnement', 'ia' => 'Systèmes & IA', 'formations' => 'Formations'] as $key => $label)
                    <button type="button" @click="tab = '{{ $key }}'; openIdx = 0"
                            :class="tab === '{{ $key }}' ? 'bg-[#2563eb] text-white shadow-sm px-5 py-2 rounded-full' : 'text-[#616161] hover:text-[#242424] px-2 py-2'"
                            class="text-xs font-semibold transition-all cursor-pointer">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            {{-- Crisp White Accordion Cards --}}
            <div class="space-y-3">
                <template x-for="(item, i) in faqs[tab]" :key="item.q">
                    <div class="rounded-[22px] bg-white border border-black/[0.04] shadow-2xs overflow-hidden">
                        <button type="button" @click="openIdx = openIdx === i ? -1 : i" class="w-full px-6 py-5 text-left flex items-center justify-between gap-4 cursor-pointer">
                            <span class="text-sm sm:text-base font-semibold text-[#242424]" x-text="item.q"></span>
                            <span class="size-7 rounded-full bg-[#f5f5e9] text-[#242424] flex items-center justify-center text-sm font-bold shrink-0" x-text="openIdx === i ? '−' : '+'"></span>
                        </button>
                        <div x-show="openIdx === i" x-transition class="px-6 pb-5 text-sm text-[#616161] leading-relaxed" x-text="item.a"></div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Exact Kora Separate Bottom Contact Strip --}}
        <div data-reveal class="mt-5 rounded-[24px] bg-[#f7f7ed] border border-black/[0.06] px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex -space-x-2">
                <span class="size-8 rounded-full bg-[#0d1118] border-2 border-[#f7f7ed] text-[10px] font-bold text-white flex items-center justify-center">ZL</span>
                <span class="size-8 rounded-full bg-[#2563eb] border-2 border-[#f7f7ed] text-[10px] font-bold text-white flex items-center justify-center">HS</span>
            </div>
            <p class="text-xs text-[#616161]">Encore des questions ? Écrivez-moi à tout moment.</p>
            <button type="button" @click="copyEmail()" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-black/[0.06] shadow-2xs text-xs font-semibold text-[#242424] hover:border-[#2563eb] transition-colors cursor-pointer">
                <span class="size-5 rounded-full bg-[#2563eb]/15 text-[#2563eb] flex items-center justify-center text-[10px]">@</span>
                <span x-text="copied ? 'Email copié !' : 'hello@zaynlondji.com'"></span>
            </button>
        </div>
    </div>
</section>

{{-- ========================================================
     9. KORA INSIGHTS / BLOG (LEFT STICKY + RIGHT TALL PHOTOGRAPHIC CARDS)
    ======================================================== --}}
@php
    $insightCovers = ['images/mockups/drilcon-group.png', 'images/mockups/ogti-safety-center.jpg'];
@endphp

<section id="insights" class="relative bg-[#f5f5e9] py-20 sm:py-28 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1440px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div data-reveal class="lg:col-span-4 lg:sticky lg:top-28">
            <h2 class="text-4xl sm:text-5xl font-semibold tracking-[-0.035em] text-[#242424]">
                Insights<span class="text-[#2563eb]">.</span>
            </h2>
            <p class="mt-4 text-sm sm:text-base text-[#616161] leading-relaxed max-w-xs">
                Retours terrain, frameworks et analyses concrètes sur le SEO, Laravel et l’IA.
            </p>
            <a href="{{ route('blog.index') }}" class="mt-7 inline-flex items-center gap-2.5 px-5 py-3 rounded-full bg-[#1c1c1c] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors">
                <span>Tout voir</span>
                <span class="size-1.5 rounded-full bg-white"></span>
            </a>
        </div>

        <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-6">
            @foreach ($latestPosts->take(2) as $i => $post)
                <a href="{{ route('blog.show', $post) }}" data-reveal data-reveal-delay="{{ $i * 100 }}"
                   class="group relative rounded-[30px] bg-[#0d1118] text-white min-h-[520px] sm:min-h-[560px] p-7 sm:p-8 flex flex-col justify-between overflow-hidden shadow-xl">
                    <img src="{{ asset($insightCovers[$i] ?? 'images/editorial/studio-backdrop.jpg') }}" alt="{{ $post->title }}" class="absolute inset-0 w-full h-full object-cover object-top brightness-[0.55] group-hover:scale-105 transition-transform duration-700">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/45 to-black/25 pointer-events-none"></div>

                    <div class="relative z-10 flex items-center justify-between gap-2">
                        <span class="px-3.5 py-1 rounded-full bg-black/55 backdrop-blur-md border border-white/15 text-xs font-medium text-white">
                            {{ $post->category }}
                        </span>
                        @if ($post->is_premium)
                            <span class="px-3 py-1 rounded-full bg-[#2563eb] text-white text-[10px] font-bold uppercase tracking-wider">
                                Premium · {{ $post->formattedPrice() }}
                            </span>
                        @endif
                    </div>

                    <div class="relative z-10">
                        <p class="text-xs text-white/75">{{ $post->published_at?->format('d M Y') }}</p>
                        <h3 class="mt-2 text-lg sm:text-[1.35rem] font-semibold leading-[1.3] {{ $i === 1 ? 'text-[#93c5fd]' : 'text-white' }} group-hover:text-white transition-colors">
                            {{ $post->title }}
                        </h3>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ========================================================
     10. KORA EXACT PRE-FOOTER CINEMATIC CTA
    ======================================================== --}}
<section class="relative bg-[#f5f5e9] px-4 sm:px-6 lg:px-8 pb-12">
    <div data-reveal class="max-w-[1440px] mx-auto rounded-[36px] sm:rounded-[44px] bg-[#0d1118] text-white px-8 sm:px-14 lg:px-18 py-12 sm:py-16 lg:py-20 relative overflow-hidden shadow-2xl min-h-[480px] sm:min-h-[540px] flex flex-col justify-between">
        <img src="{{ asset('images/editorial/hero-backdrop.jpg') }}" alt="Passer à l'action" class="absolute inset-0 w-full h-full object-cover object-center">
        <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/80 via-[#0d1118]/35 to-[#0d1118]/50 pointer-events-none"></div>

        <div class="relative z-10">
            <span class="inline-block px-3.5 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/20 text-xs font-medium text-white">
                Feuille de route actionnable
            </span>
        </div>

        <div class="relative z-10 mt-10 grid grid-cols-1 lg:grid-cols-12 gap-10 items-end">
            <div class="lg:col-span-7">
                <h2 class="text-3xl sm:text-5xl lg:text-[3.5rem] font-semibold tracking-[-0.035em] leading-[1.08] text-white max-w-xl">
                    Trouvons votre prochain levier de croissance.
                </h2>
                <div class="mt-8">
                    <a href="{{ route('contact') }}" class="group inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full bg-white hover:bg-[#2563eb] text-[#1c1c1c] hover:text-white text-xs sm:text-sm font-semibold shadow-xl transition-all hover:scale-[1.02]">
                        <span>Discuter d’un projet</span>
                        <x-icon-arrow direction="up-right" class="size-3.5" />
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="rounded-[24px] bg-black/55 backdrop-blur-md border border-white/15 p-6">
                    <p class="text-xs sm:text-sm text-white/90 leading-relaxed italic">
                        « Ce qui fait la différence, c’est l’engagement à construire nos capacités internes plutôt que de créer une dépendance. »
                    </p>
                    <div class="mt-4 pt-4 border-t border-white/15 flex items-center gap-3">
                        <span class="size-8 rounded-full bg-[#2563eb] text-white text-xs font-bold flex items-center justify-center">ZL</span>
                        <div>
                            <p class="text-xs font-semibold text-white">Zayn LONDJI</p>
                            <p class="text-[11px] text-white/65">Stratégie · Systèmes · IA &amp; Motion</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
