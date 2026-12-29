@php
    $fallbackCovers = [
        'images/mockups/drilcon-group.webp',
        'images/mockups/ogti-safety-center.jpg',
        'images/mockups/marius-feudjio.webp',
        'images/mockups/kmertrade.webp',
    ];
@endphp

<div id="blog-grid"
     x-data="{
        floating: false,
        scrollToGrid() {
            const target = document.getElementById('blog-grid');
            if (target) {
                const top = target.getBoundingClientRect().top + window.scrollY - 96;
                window.scrollTo({ top, behavior: 'smooth' });
            }
        },
        init() {
            const anchor = this.$refs.blogFilterAnchor;
            const grid = this.$el;
            const update = () => {
                if (!anchor || !grid) return;
                const a = anchor.getBoundingClientRect();
                const g = grid.getBoundingClientRect();
                this.floating = a.bottom < 86 && g.bottom > 240;
            };
            window.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update, { passive: true });
            update();
        }
     }">
    {{-- Filter & Search Header (Title Left + Clean 2-Line Filter Block Right) --}}
    <div x-ref="blogFilterAnchor" class="mb-12 sm:mb-16 flex flex-col lg:flex-row lg:items-end justify-between gap-8 lg:gap-14">
        <div class="lg:max-w-md shrink-0">
            <h2 class="text-3xl sm:text-5xl font-semibold tracking-[-0.035em] text-[#242424]">
                Tous les articles<span class="text-[#2563eb]">.</span>
            </h2>
            <p class="mt-3 text-sm sm:text-base text-[#616161]">
                Filtrez par thématique, format d’accès ou mot-clé — la barre vous suit au scroll.
            </p>
        </div>

        <div class="rounded-[26px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 sm:p-4 space-y-3 lg:max-w-[680px] w-full">
            {{-- Categories Row --}}
            <div class="flex flex-wrap items-center lg:justify-end gap-2">
                <button wire:click="$set('category', '')" type="button"
                        class="min-h-[40px] px-4 sm:px-5 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer {{ $category === '' ? 'bg-[#0d1118] text-white shadow-sm' : 'bg-white text-[#525252] hover:text-[#242424] border border-black/[0.05]' }}">
                    Tous
                </button>
                @foreach ($categories as $cat)
                    <button wire:click="setCategory('{{ addslashes($cat) }}')" type="button"
                            class="min-h-[40px] px-4 sm:px-5 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer {{ $category === $cat ? 'bg-[#2563eb] text-white shadow-sm' : 'bg-white text-[#525252] hover:text-[#242424] border border-black/[0.05]' }}">
                        {{ $cat }}
                    </button>
                @endforeach
            </div>

            {{-- Access Toggle + Search Row --}}
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-2.5 border-t border-black/[0.05]">
                <div class="inline-flex rounded-full bg-white border border-black/[0.05] p-1 text-xs font-semibold self-start">
                    <button wire:click="setAccess('all')" type="button" class="px-3.5 py-1.5 rounded-full cursor-pointer transition-colors {{ $access === 'all' ? 'bg-[#0d1118] text-white' : 'text-[#616161]' }}">Tout</button>
                    <button wire:click="setAccess('free')" type="button" class="px-3.5 py-1.5 rounded-full cursor-pointer transition-colors {{ $access === 'free' ? 'bg-[#0d1118] text-white' : 'text-[#616161]' }}">Libres</button>
                    <button wire:click="setAccess('premium')" type="button" class="px-3.5 py-1.5 rounded-full cursor-pointer transition-colors {{ $access === 'premium' ? 'bg-[#2563eb] text-white' : 'text-[#616161]' }}">Premium</button>
                </div>

                <input wire:model.live.debounce.250ms="search" type="search" placeholder="Rechercher un sujet, SEO, Laravel, IA..." class="rounded-full bg-white border border-black/[0.08] px-4 py-2 text-xs text-[#242424] focus:outline-none focus:border-[#2563eb] w-full sm:w-64">
            </div>
        </div>
    </div>

    {{-- Floating Morphed Filter Dock on Scroll --}}
    <div
        x-show="floating"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-6 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-6 scale-95"
        class="fixed bottom-4 inset-x-3 sm:inset-x-auto sm:bottom-6 sm:left-1/2 sm:-translate-x-1/2 z-40 pointer-events-auto"
    >
        <div class="rounded-full bg-[#0d1118]/92 backdrop-blur-xl border border-white/15 shadow-[0_16px_48px_rgba(13,17,24,0.35)] p-1.5 flex items-center gap-1.5 max-w-full">
            <span class="hidden md:inline-flex items-center gap-1.5 pl-3 pr-2 text-[11px] font-semibold text-white/60 shrink-0">
                <span class="size-2 rounded-full bg-[#2563eb]"></span>
                Blog
            </span>
            <div class="flex items-center gap-1 overflow-x-auto no-scrollbar">
                <button wire:click="$set('category', '')" @click="scrollToGrid()" type="button"
                        class="min-h-[38px] px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0 {{ $category === '' ? 'bg-white text-[#0d1118]' : 'text-white/75 hover:text-white hover:bg-white/10' }}">
                    Tous
                </button>
                @foreach ($categories as $cat)
                    <button wire:click="setCategory('{{ addslashes($cat) }}')" @click="scrollToGrid()" type="button"
                            class="min-h-[38px] px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0 {{ $category === $cat ? 'bg-[#2563eb] text-white' : 'text-white/75 hover:text-white hover:bg-white/10' }}">
                        {{ $cat }}
                    </button>
                @endforeach
                <span class="h-4 w-px bg-white/15 mx-1 shrink-0"></span>
                <button wire:click="setAccess('{{ $access === 'premium' ? 'all' : 'premium' }}')" @click="scrollToGrid()" type="button"
                        class="min-h-[38px] px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer shrink-0 {{ $access === 'premium' ? 'bg-[#2563eb] text-white' : 'text-white/75 hover:text-white hover:bg-white/10' }}">
                    Premium
                </button>
            </div>
        </div>
    </div>

    {{-- Articles Grid --}}
    @if ($posts->isEmpty())
        <div class="rounded-[30px] bg-white border border-black/[0.06] p-14 text-center">
            <p class="text-sm text-[#616161]">Aucun article ne correspond à ces critères pour le moment.</p>
            <button wire:click="$set('category', ''); $set('access', 'all'); $set('search', '')" type="button" class="mt-4 px-5 py-2.5 rounded-full bg-[#0d1118] text-white text-xs font-semibold cursor-pointer">
                Réinitialiser les filtres
            </button>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 sm:gap-10">
            @foreach ($posts as $idx => $post)
                @php
                    $customCover = $post->coverImageUrl();
                    $cover = $customCover ?: asset($fallbackCovers[$idx % count($fallbackCovers)]);
                @endphp
                <article class="group rounded-[30px] sm:rounded-[36px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-3.5 shadow-sm hover:shadow-xl transition-all duration-500 flex flex-col gap-3">
                    <a href="{{ route('blog.show', $post) }}" class="relative rounded-[22px] sm:rounded-[26px] overflow-hidden h-[210px] sm:h-[230px] bg-[#0d1118] block">
                        @php $blogCardDims = app(\App\Services\SeoService::class)->imageDimensions($cover); @endphp
                        <img src="{{ $cover }}" alt="{{ $post->cover_image_alt ?: $post->title }}" @if(!empty($blogCardDims['width'])) width="{{ $blogCardDims['width'] }}" height="{{ $blogCardDims['height'] }}" @endif loading="lazy" decoding="async" class="w-full h-full object-cover {{ $customCover ? 'object-center' : 'object-top' }} brightness-[0.72] group-hover:scale-105 transition-transform duration-700">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent"></div>
                        <div class="absolute top-3.5 left-3.5 right-3.5 flex items-center justify-between gap-2">
                            <span class="px-3 py-1 rounded-full bg-black/60 backdrop-blur-md border border-white/15 text-[11px] font-semibold text-white">
                                {{ $post->category }}
                            </span>
                            @if ($post->is_premium)
                                <span class="px-3 py-1 rounded-full bg-[#2563eb] text-white text-[10px] font-bold uppercase tracking-wider">
                                    Premium · {{ $post->formattedPrice() }}
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full bg-white/92 text-[#242424] text-[10px] font-bold uppercase tracking-wider">
                                    Libre
                                </span>
                            @endif
                        </div>
                    </a>

                    <div class="rounded-[22px] sm:rounded-[26px] bg-white border border-black/[0.04] p-6 sm:p-7 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="uppercase tracking-[0.14em] font-semibold text-[#737373]">{{ $post->published_at?->format('d M Y') }}</span>
                                <span class="px-3 py-1 rounded-full bg-[#f5f5e9] border border-black/[0.05] font-semibold text-[#242424]">{{ $post->reading_time_minutes }} min</span>
                            </div>

                            <h3 class="mt-3.5 text-lg sm:text-xl font-semibold text-[#242424] group-hover:text-[#2563eb] transition-colors leading-snug tracking-[-0.02em]">
                                <a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a>
                            </h3>

                            <p class="mt-3 text-sm text-[#616161] leading-relaxed line-clamp-3">
                                {{ $post->excerpt }}
                            </p>
                        </div>

                        <div class="mt-6 pt-5 border-t border-black/[0.06] flex items-center justify-between">
                            <span class="text-xs text-[#737373]">{{ $post->author?->name ?? (\App\Models\SiteSetting::get('site_name') ?: 'Zayn LONDJI') }}</span>
                            <a href="{{ route('blog.show', $post) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0d1118] group-hover:text-[#2563eb] transition-colors">
                                <span>Lire l’article</span>
                                <x-icon-arrow direction="up-right" class="size-3.5" />
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Kora Custom Pagination Bar (Livewire) --}}
        @if ($posts->hasPages())
            <div class="mt-14 sm:mt-16 flex flex-wrap items-center justify-center gap-2.5">
                <button type="button" wire:click="previousPage" @click="scrollToGrid()" @disabled($posts->onFirstPage())
                        class="group inline-flex items-center gap-1.5 min-h-[42px] px-5 py-2.5 rounded-full bg-white border border-black/[0.08] text-xs font-semibold text-[#242424] transition-colors {{ $posts->onFirstPage() ? 'opacity-40 cursor-not-allowed' : 'hover:border-[#2563eb] hover:text-[#2563eb] cursor-pointer' }}">
                    <x-icon-arrow direction="left" class="size-3.5" />
                    <span>Précédent</span>
                </button>

                @for ($p = 1; $p <= $posts->lastPage(); $p++)
                    <button type="button" wire:click="gotoPage({{ $p }})" @click="scrollToGrid()"
                            class="size-10 rounded-full border text-xs font-semibold transition-all cursor-pointer {{ $posts->currentPage() === $p ? 'bg-[#0d1118] text-white border-[#0d1118] shadow-md' : 'bg-white text-[#525252] border-black/[0.08] hover:border-[#2563eb]' }}">
                        {{ $p }}
                    </button>
                @endfor

                <button type="button" wire:click="nextPage" @click="scrollToGrid()" @disabled(! $posts->hasMorePages())
                        class="group inline-flex items-center gap-1.5 min-h-[42px] px-5 py-2.5 rounded-full bg-white border border-black/[0.08] text-xs font-semibold text-[#242424] transition-colors {{ ! $posts->hasMorePages() ? 'opacity-40 cursor-not-allowed' : 'hover:border-[#2563eb] hover:text-[#2563eb] cursor-pointer' }}">
                    <span>Suivant</span>
                    <x-icon-arrow direction="right" class="size-3.5" />
                </button>
            </div>
        @endif
    @endif
</div>
