{{-- ========================================================
     8. KORA EXACT TABBED FAQ + CONTACT STRIP
    ======================================================== --}}
@php
    $site = $site ?? \App\Models\SiteSetting::allKeyed();
    $showFaq = filter_var($site['home_show_faq'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $showBlog = filter_var($site['home_show_blog'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $ctaBadge = $site['home_cta_badge'] ?? 'Échange découverte gratuit · 30 min';
    $ctaTitle = $site['home_cta_title'] ?? 'Faisons le point sur vos objectifs et les leviers qui feront la différence.';
    $ctaText = $site['home_cta_text'] ?? 'Besoin d’attirer plus de clients qualifiés, refondre votre site, lancer des campagnes Google/Meta Ads ou structurer vos outils internes ? Parlons-en directement.';
@endphp
@if ($showFaq)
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
                    { q: 'Qui peut faire appel à vous ?', a: 'J’accompagne des dirigeants, PME, cabinets spécialisés et groupes multi-filiales qui veulent générer des demandes qualifiées, professionnaliser leur présence web ou structurer leurs outils internes.' },
                    { q: 'Faut-il déjà avoir un site web ?', a: 'Non. Nous pouvons créer votre premier site orienté conversion, refondre un site existant (WordPress, Drupal ou sur mesure) ou démarrer directement par vos priorités : référencement Google, campagnes publicitaires ou outil métier.' },
                    { q: 'Dans quelles zones intervenez-vous ?', a: 'J’interviens au Cameroun, en Afrique francophone et en Europe, avec des missions déjà menées localement et à distance.' },
                    { q: 'Avec qui vais-je échanger pendant le projet ?', a: 'Vous échangez directement avec moi du diagnostic à la livraison. Je reste votre interlocuteur unique et coordonne les ressources nécessaires selon le périmètre.' }
                ],
                accompagnement: [
                    { q: 'Dois-je prendre tous vos services ?', a: 'Non. Vous pouvez activer un levier précis (audit, SEO, campagnes Google Ads / Meta Ads, site web, ERP ou automatisation) ou les combiner dans un accompagnement global.' },
                    { q: 'Comment sont gérées les campagnes Google Ads et Meta Ads ?', a: 'Les campagnes tournent directement sur vos propres comptes publicitaires, avec un budget 100 % transparent, un tracking des conversions fiable et des points réguliers sur le coût par lead.' },
                    { q: 'Pouvez-vous reprendre un site WordPress ou Drupal déjà en place ?', a: 'Oui. Nous auditons l’existant (structure, vitesse, SEO, sécurité, formulaires et connexions CRM) avant de décider ce qu’il faut optimiser, refondre ou reconnecter.' },
                    { q: 'Recevrai-je une proposition détaillée avant le démarrage ?', a: 'Oui. Après l’échange découverte de 30 minutes, je vous remets une proposition claire précisant objectifs, livrables, calendrier et budget. Rien ne démarre sans votre validation.' },
                    { q: 'Resterai-je propriétaire de mes outils et comptes ?', a: 'À 100 %. Votre site web, votre code, vos comptes publicitaires Google Ads / Meta Ads et vos données vous appartiennent intégralement.' }
                ],
                automatisation: [
                    { q: 'Quels exemples concrets peut-on automatiser ?', a: 'Connexion entre votre site web et votre CRM (type Zoho CRM), qualification automatique des leads, relances commerciales, alertes WhatsApp, préparation de rapports ou centralisation des données.' },
                    { q: 'Quand faut-il passer d’Excel à un ERP/CRM métier léger ?', a: 'Dès que vos équipes perdent du temps à recopier des informations entre fichiers, notes et conversations pour suivre clients, chantiers, encaissements, dépenses ou avances.' },
                    { q: 'Faut-il obligatoirement utiliser l’intelligence artificielle ?', a: 'Non. L’IA est déployée uniquement lorsqu’elle apporte un gain concret et fiable. De nombreux flux fonctionnent très bien avec des automatisations classiques (n8n, Make, APIs).' },
                    { q: 'Mon équipe saura-t-elle utiliser les outils livrés ?', a: 'Oui. La prise en main fait partie de la mission : formation des utilisateurs, repères opérationnels et documentation claire.' }
                ],
                formations: [
                    { q: 'Quels sujets sont abordés dans les formations ?', a: 'Les programmes couvrent le référencement Google (SEO & Google Business Profile), les campagnes publicitaires et les automatisations avec l’IA.' },
                    { q: 'Faut-il déjà avoir des connaissances techniques ?', a: 'Cela dépend du module. Chaque page formation indique précisément le niveau requis et les prérequis. Vous pouvez aussi me contacter avant de choisir.' },
                    { q: 'Proposez-vous des ateliers privés pour les entreprises ?', a: 'Oui. J’interviens sur mesure pour former vos équipes à vos propres outils (SEO, WordPress, campagnes publicitaires ou workflows IA).' },
                    { q: 'Puis-je suivre une formation à mon rythme ?', a: 'Oui. Les contenus sont structurés en modules accessibles depuis votre espace membre, à votre rythme.' }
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
                @foreach (['general' => 'Général', 'accompagnement' => 'Accompagnement', 'automatisation' => 'Automatisation', 'formations' => 'Formations'] as $key => $label)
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
            <div class="flex items-center">
                <img src="{{ asset('images/people/zayn-londji.webp') }}" alt="Portrait illustré de Zayn LONDJI" class="size-8 rounded-full object-cover object-[center_38%] border-2 border-[#f7f7ed]">
            </div>
            <p class="text-xs text-[#616161]">Encore des questions ? Écrivez-moi à tout moment.</p>
            <button type="button" @click="copyEmail()" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-black/[0.06] shadow-2xs text-xs font-semibold text-[#242424] hover:border-[#2563eb] transition-colors cursor-pointer">
                <span class="size-5 rounded-full bg-[#2563eb]/15 text-[#2563eb] flex items-center justify-center text-[10px]">@</span>
                <span x-text="copied ? 'Email copié !' : 'hello@zaynlondji.com'"></span>
            </button>
        </div>
    </div>
</section>
@endif

{{-- ========================================================
     9. KORA INSIGHTS / BLOG (LEFT STICKY + RIGHT TALL PHOTOGRAPHIC CARDS)
    ======================================================== --}}
@php
    $insightCovers = ['images/mockups/drilcon-group.png', 'images/mockups/ogti-safety-center.jpg'];
@endphp

@if ($showBlog)
<section id="insights" class="relative bg-[#f5f5e9] py-20 sm:py-28 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1440px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div data-reveal class="lg:col-span-4 lg:sticky lg:top-28">
                <h2 class="text-4xl sm:text-5xl font-semibold tracking-[-0.035em] text-[#242424]">
                Conseils &amp; analyses<span class="text-[#2563eb]">.</span>
            </h2>
            <p class="mt-4 text-sm sm:text-base text-[#616161] leading-relaxed max-w-xs">
                Retours d’expérience sur le référencement Google, les campagnes publicitaires, les sites web, les ERP métier et l’automatisation.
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
                    <img src="{{ asset($insightCovers[$i] ?? 'images/editorial/hero-backdrop.jpg') }}" alt="{{ $post->title }}" class="absolute inset-0 w-full h-full object-cover object-top brightness-[0.55] group-hover:scale-105 transition-transform duration-700">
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
@endif

{{-- ========================================================
     10. KORA EXACT PRE-FOOTER CINEMATIC CTA
    ======================================================== --}}
<section class="relative bg-[#f5f5e9] px-4 sm:px-6 lg:px-8 pb-12">
    <div data-reveal class="max-w-[1440px] mx-auto rounded-[36px] sm:rounded-[44px] bg-[#0d1118] text-white px-8 sm:px-14 lg:px-18 py-12 sm:py-16 lg:py-20 relative overflow-hidden shadow-2xl min-h-[480px] sm:min-h-[540px] flex flex-col justify-between">
        <img src="{{ asset('images/editorial/hero-backdrop.jpg') }}" alt="Passer à l'action" class="absolute inset-0 w-full h-full object-cover object-center">
        <div class="absolute inset-0 bg-gradient-to-r from-[#0d1118]/80 via-[#0d1118]/35 to-[#0d1118]/50 pointer-events-none"></div>

        <div class="relative z-10">
                <span class="inline-block px-3.5 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/20 text-xs font-medium text-white">
                {{ $ctaBadge }}
            </span>
        </div>

        <div class="relative z-10 mt-10 grid grid-cols-1 lg:grid-cols-12 gap-10 items-end">
            <div class="lg:col-span-7">
                <h2 class="text-3xl sm:text-5xl lg:text-[3.5rem] font-semibold tracking-[-0.035em] leading-[1.08] text-white max-w-xl">
                    {{ $ctaTitle }}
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
                    <p class="text-xs sm:text-sm text-white/90 leading-relaxed">
                        {{ $ctaText }}
                    </p>
                    <div class="mt-4 pt-4 border-t border-white/15 flex items-center gap-3">
                        <img src="{{ asset('images/people/zayn-londji.webp') }}" alt="Portrait illustré de Zayn LONDJI" class="size-8 rounded-full object-cover object-[center_38%] border border-white/30">
                        <div>
                            <p class="text-xs font-semibold text-white">Zayn LONDJI</p>
                            <p class="text-[11px] text-white/65">Stratège Digital · Acquisition, Web &amp; Systèmes</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
