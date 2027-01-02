@php
    $site = \App\Models\SiteSetting::allKeyed();
    $seo = app(\App\Services\SeoService::class);
    $tracking = app(\App\Services\TrackingService::class);
    $contactEmail = $site['contact_email'] ?: 'hello@zaynlondji.com';
    $bookingUrl = filled($site['booking_url'] ?? null) ? $site['booking_url'] : route('contact');
    $announcementOn = filter_var($site['announcement_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN) && filled($site['announcement_text'] ?? null);

    $decodeSection = static fn (string $name): string => html_entity_decode(trim($__env->yieldContent($name)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $metaTitle = $decodeSection('title') ?: ($site['default_meta_title'] ?: 'Zayn LONDJI — Acquisition digitale, web & outils métier');
    $metaDescription = $decodeSection('meta_description') ?: ($site['default_meta_description'] ?: '');
    $metaRobots = $seo->robotsDirectiveFor(request(), $decodeSection('meta_robots') ?: null);
    $canonicalOverride = $decodeSection('canonical_url');
    $canonicalUrl = $seo->canonicalUrl($canonicalOverride !== '' ? $canonicalOverride : null, request());
    $ogType = $decodeSection('og_type') ?: 'website';
    $ogImageRaw = $decodeSection('og_image');
    $ogImageUrl = $seo->resolveImageUrl($ogImageRaw !== '' ? $ogImageRaw : null) ?? $seo->defaultOgImageUrl();
    $ogImageDims = $seo->imageDimensions($ogImageUrl);
    $ogImageAlt = $decodeSection('og_image_alt') ?: $metaTitle;
    $siteName = $site['site_name'] ?: 'Zayn LONDJI';
    $cookieConsentVersion = trim((string) ($site['legal_consent_version'] ?? '2')) ?: '2';
    $cookieValidityDays = max(1, (int) ($site['legal_cookie_validity_days'] ?? 180));
    $cookieConsentRequired = ($site['legal_cookie_banner_mode'] ?? 'auto') === 'always'
        || ($tracking->shouldTrack(request()) && count($tracking->activeTools()) > 0);
    $twitterHandle = trim((string) ($site['seo_twitter_handle'] ?? ''));
    if ($twitterHandle !== '' && ! str_starts_with($twitterHandle, '@')) {
        $twitterHandle = '@'.$twitterHandle;
    }
    $googleVerify = trim((string) ($site['seo_google_verification'] ?? ''));
    $bingVerify = trim((string) ($site['seo_bing_verification'] ?? ''));
    $metaVerify = trim((string) ($site['seo_meta_verification'] ?? ''));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $metaRobots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="sitemap" type="application/xml" title="Sitemap" href="{{ route('seo.sitemap') }}">
    <link rel="alternate" type="application/rss+xml" title="Blog — {{ $siteName }}" href="{{ route('seo.rss') }}">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <meta name="theme-color" content="#0d1118">
    @if ($googleVerify !== '')
        <meta name="google-site-verification" content="{{ $googleVerify }}">
    @endif
    @if ($bingVerify !== '')
        <meta name="msvalidate.01" content="{{ $bingVerify }}">
    @endif
    @if ($metaVerify !== '')
        <meta name="facebook-domain-verification" content="{{ $metaVerify }}">
    @endif

    {{-- Open Graph --}}
    <meta property="og:locale" content="fr_FR">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImageUrl }}">
    @if (! empty($ogImageDims['width']) && ! empty($ogImageDims['height']))
        <meta property="og:image:width" content="{{ $ogImageDims['width'] }}">
        <meta property="og:image:height" content="{{ $ogImageDims['height'] }}">
    @endif
    <meta property="og:image:alt" content="{{ $ogImageAlt }}">

    {{-- Twitter / X Cards --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:image" content="{{ $ogImageUrl }}">
    @if ($twitterHandle !== '')
        <meta name="twitter:site" content="{{ $twitterHandle }}">
    @endif

    @stack('meta_head')

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon-bleu.svg') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ route('seo.manifest') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Syne:wght@700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <script type="application/ld+json">{!! json_encode($seo->globalJsonLd(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @stack('json_ld')

</head>
<body class="bg-[#f5f5e9] text-[#0d1118] antialiased selection:bg-[#2563eb] selection:text-white">
    @if ($announcementOn)
        <div class="bg-[#0d1118] text-white text-center text-xs py-2.5 px-4 border-b border-white/10">
            @if (filled($site['announcement_url'] ?? null))
                <a href="{{ $site['announcement_url'] }}" class="inline-flex items-center hover:text-[#60a5fa] transition-colors font-medium">
                    {{ $site['announcement_text'] }}<x-icon-arrow direction="right" class="inline size-3 ml-1" />
                </a>
            @else
                <span class="font-medium">{{ $site['announcement_text'] }}</span>
            @endif
        </div>
    @endif
    {{-- Kora-inspired Floating Pill Header --}}
    <header x-data="{ open: false }" class="fixed top-4 sm:top-6 inset-x-0 z-50 px-4 sm:px-5 pointer-events-none">
        <div class="max-w-[1560px] mx-auto flex items-center justify-between gap-4">
            {{-- Left Floating Pill --}}
            <div class="pointer-events-auto inline-flex items-center gap-6 lg:gap-8 px-3.5 sm:px-6 py-2 sm:py-3 rounded-full bg-[#f7f7ed]/95 backdrop-blur-md border border-white/80 shadow-[0_6px_24px_rgba(13,17,24,0.12),inset_0_1px_0_rgba(255,255,255,0.9)]">
                <a href="{{ route('home') }}" class="flex items-center gap-2 hover:opacity-85 transition-opacity" aria-label="Zayn LONDJI — Accueil">
                    <span class="font-display text-lg sm:text-xl font-extrabold tracking-tight text-[#0d1118] leading-none">
                        ZL<span class="text-[#2563eb]">.</span>
                    </span>
                </a>

                <nav class="hidden md:flex items-center gap-6 lg:gap-7 text-xs font-medium text-[#0d1118]/80">
                    <a href="{{ route('case-studies.index') }}" class="hover:text-[#2563eb] transition-colors {{ request()->routeIs('case-studies.*') ? 'text-[#2563eb] font-semibold' : '' }}">
                        Études de cas
                    </a>
                    <a href="{{ route('services') }}" class="hover:text-[#2563eb] transition-colors {{ request()->routeIs('services') ? 'text-[#2563eb] font-semibold' : '' }}">
                        Services
                    </a>
                    <a href="{{ route('courses.index') }}" class="hover:text-[#2563eb] transition-colors {{ request()->routeIs('courses.*') ? 'text-[#2563eb] font-semibold' : '' }}">
                        Formations
                    </a>
                    <a href="{{ route('blog.index') }}" class="hover:text-[#2563eb] transition-colors {{ request()->routeIs('blog.*') ? 'text-[#2563eb] font-semibold' : '' }}">
                        Blog
                    </a>
                    <a href="{{ route('about') }}" class="hover:text-[#2563eb] transition-colors {{ request()->routeIs('about') ? 'text-[#2563eb] font-semibold' : '' }}">
                        À propos
                    </a>
                </nav>
            </div>

            {{-- Right Floating Auth + CTA Pill --}}
            <div class="pointer-events-auto hidden md:flex items-center gap-2.5">
                @auth
                    <a href="{{ route('member.dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white/95 hover:bg-white border border-[#0d1118]/[0.08] text-[#0d1118] text-xs font-semibold shadow-sm transition-colors">
                        <span class="size-2 rounded-full bg-[#2563eb]"></span>
                        <span>Mon espace</span>
                    </a>
                    @if (auth()->user()->is_admin)
                        <a href="{{ url('/'.config('app.admin_path')) }}" class="inline-flex items-center px-3.5 py-2.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold shadow-sm transition-colors">
                            Admin
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2.5 rounded-full bg-white/95 hover:bg-white border border-[#0d1118]/[0.08] text-[#0d1118] text-xs font-semibold shadow-sm transition-colors">
                        Connexion
                    </a>
                @endauth

                <a href="{{ route('contact') }}" class="inline-flex items-center gap-2.5 pl-5 pr-2 py-2 rounded-full bg-[#0d1118] hover:bg-[#1a2230] text-white text-xs font-semibold shadow-lg hover:scale-[1.02] active:scale-[0.98] transition-all">
                    <span>{{ $site['header_cta_label'] ?: 'Discuter d’un projet' }}</span>
                    <span class="size-7 rounded-full bg-[#2563eb] flex items-center justify-center text-white">
                        <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </span>
                </a>
            </div>

            {{-- Mobile Menu Toggle --}}
            <div class="pointer-events-auto md:hidden">
                <button @click="open = !open" type="button" class="size-10 sm:size-11 rounded-full bg-white/95 backdrop-blur-md border border-[#0d1118]/10 flex items-center justify-center text-[#0d1118] shadow-md" aria-label="Menu">
                    <svg x-show="!open" class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg x-show="open" x-cloak class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Mobile Drawer --}}
        <div x-show="open" x-transition x-cloak @click.outside="open = false" class="pointer-events-auto md:hidden mt-3 mx-auto max-w-[calc(100vw-2rem)] rounded-[28px] bg-white/98 backdrop-blur-xl border border-[#0d1118]/10 p-6 shadow-2xl">
            <nav class="flex flex-col gap-3 text-sm font-medium text-[#0d1118]">
                <a href="{{ route('case-studies.index') }}" class="py-2.5 border-b border-[#0d1118]/[0.06] hover:text-[#2563eb]">Études de cas</a>
                <a href="{{ route('services') }}" class="py-2.5 border-b border-[#0d1118]/[0.06] hover:text-[#2563eb]">Services</a>
                <a href="{{ route('courses.index') }}" class="py-2.5 border-b border-[#0d1118]/[0.06] hover:text-[#2563eb]">Formations</a>
                <a href="{{ route('blog.index') }}" class="py-2.5 border-b border-[#0d1118]/[0.06] hover:text-[#2563eb]">Blog</a>
                <a href="{{ route('about') }}" class="py-2.5 border-b border-[#0d1118]/[0.06] hover:text-[#2563eb]">À propos</a>
                @auth
                    <a href="{{ route('member.dashboard') }}" class="py-2.5 border-b border-[#0d1118]/[0.06] font-semibold text-[#2563eb]">Mon espace membre</a>
                    @if (auth()->user()->is_admin)
                        <a href="{{ url('/'.config('app.admin_path')) }}" class="py-2.5 border-b border-[#0d1118]/[0.06] font-semibold text-[#0d1118]">Back-office Admin</a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="py-2.5 border-b border-[#0d1118]/[0.06] font-semibold text-[#2563eb]">Connexion / Inscription</a>
                @endauth
                <a href="{{ route('contact') }}" class="group mt-2 inline-flex items-center justify-center gap-2 py-3.5 rounded-full bg-[#0d1118] text-white font-semibold text-xs">
                    <span>Discuter d’un projet</span>
                    <x-icon-arrow direction="up-right" class="size-3.5" />
                </a>
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    {{-- Exact Kora Soft Rounded Footer (Newsletter + 2-Tone Headline + Pill Nav + Giant Wordmark) --}}
    <footer class="px-3 sm:px-5 pb-6 pt-4 bg-[#f5f5e9]" x-data="{ copied: false, copy() { navigator.clipboard?.writeText(@js($contactEmail)); this.copied = true; setTimeout(() => this.copied = false, 2000); } }">
        <div class="max-w-[1440px] mx-auto rounded-[36px] sm:rounded-[44px] bg-[#f7f7ed] text-[#242424] px-6 sm:px-12 lg:px-16 pt-16 sm:pt-20 pb-12 sm:pb-14 border border-black/[0.06] shadow-sm overflow-hidden">
            {{-- Top Row: Newsletter Left + 2-Tone Headline & Contact Pills Right --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 pb-16 border-b border-black/[0.06]">
                <div class="lg:col-span-5 flex flex-col justify-between gap-8">
                    <div>
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-2">
                            <span class="font-display text-xl font-extrabold tracking-tight text-[#0d1118]">ZL<span class="text-[#2563eb]">.</span></span>
                            <span class="text-xs font-semibold text-[#616161]">{{ $site['site_name'] }}</span>
                        </a>
                        <p class="mt-2 text-xs text-[#737373]">
                            {{ $site['site_tagline'] }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-[#242424] mb-3">Recevoir mes analyses &amp; ressources.</p>
                        <form action="{{ route('contact') }}" method="GET" class="flex items-center rounded-full bg-white border border-black/[0.08] p-1.5 max-w-sm shadow-2xs">
                            <input type="email" name="email" placeholder="Votre email professionnel" class="flex-1 bg-transparent px-4 py-2 text-xs text-[#242424] focus:outline-none">
                            <button type="submit" class="px-5 py-2.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold transition-colors cursor-pointer">
                                S’abonner
                            </button>
                        </form>
                        <p class="mt-2 text-[11px] text-[#9c9c9c]">Zéro spam. Uniquement des retours terrain utiles.</p>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <h3 class="text-2xl sm:text-3xl font-semibold tracking-[-0.03em] leading-snug max-w-xl">
                        <span class="text-[#737373] font-medium">{{ $site['footer_headline_muted'] }}</span><br>
                        <span class="text-[#242424]">{{ $site['footer_headline_strong'] }}</span>
                    </h3>

                    <div class="mt-6 flex items-center gap-3">
                        <x-author-avatar size="size-10" border="border border-black/10" :site="$site" />
                        <div>
                            <p class="text-xs font-semibold text-[#242424]">{{ $site['site_name'] }}</p>
                            <p class="text-[11px] text-[#737373]">{{ \App\Models\SiteSetting::authorBio($site) }}</p>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="{{ $bookingUrl }}" @if(str_starts_with($bookingUrl, 'http') && !str_contains($bookingUrl, request()->getHost())) target="_blank" rel="noopener" @endif class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white border border-black/[0.06] shadow-2xs text-xs font-semibold text-[#242424] hover:border-[#2563eb] transition-colors">
                            <span>Prendre rendez-vous</span>
                            <x-icon-arrow direction="up-right" class="size-3.5" />
                        </a>
                        <button type="button" @click="copy()" class="inline-flex items-center gap-2.5 pl-2 pr-4 py-1.5 rounded-full bg-white border border-black/[0.06] shadow-2xs text-xs font-semibold text-[#242424] hover:border-[#2563eb] transition-colors cursor-pointer">
                            <span class="size-6 rounded-full bg-[#2563eb] text-white flex items-center justify-center text-[10px]">@</span>
                            <span x-text="copied ? 'Copié !' : @js($contactEmail)"></span>
                            <span class="text-[10px] text-[#9c9c9c] font-normal">(cliquer pour copier)</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Middle Row: Circular Socials + Pill Navigation Links --}}
            <div class="py-10 border-b border-black/[0.06] flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div>
                    <p class="text-[10px] uppercase tracking-[0.16em] text-[#9c9c9c] font-semibold mb-3">Réseaux</p>
                    <div class="flex items-center gap-2">
                        @if (filled($site['social_facebook'] ?? null))
                            <a href="{{ $site['social_facebook'] }}" target="_blank" rel="noopener" class="size-9 rounded-full bg-white border border-black/[0.06] flex items-center justify-center text-xs font-bold text-[#242424] hover:bg-[#2563eb] hover:text-white transition-colors" aria-label="Facebook">fb</a>
                        @endif
                        @if (filled($site['social_linkedin'] ?? null))
                            <a href="{{ $site['social_linkedin'] }}" target="_blank" rel="noopener" class="size-9 rounded-full bg-white border border-black/[0.06] flex items-center justify-center text-xs font-bold text-[#242424] hover:bg-[#2563eb] hover:text-white transition-colors" aria-label="LinkedIn">in</a>
                        @endif
                        @if (filled($site['social_github'] ?? null))
                            <a href="{{ $site['social_github'] }}" target="_blank" rel="noopener" class="size-9 rounded-full bg-white border border-black/[0.06] flex items-center justify-center text-xs font-bold text-[#242424] hover:bg-[#2563eb] hover:text-white transition-colors" aria-label="GitHub">GH</a>
                        @endif
                        @if (filled($site['social_instagram'] ?? null))
                            <a href="{{ $site['social_instagram'] }}" target="_blank" rel="noopener" class="size-9 rounded-full bg-white border border-black/[0.06] flex items-center justify-center text-xs font-bold text-[#242424] hover:bg-[#2563eb] hover:text-white transition-colors" aria-label="Instagram">IG</a>
                        @endif
                        @if (filled($site['social_youtube'] ?? null))
                            <a href="{{ $site['social_youtube'] }}" target="_blank" rel="noopener" class="size-9 rounded-full bg-white border border-black/[0.06] flex items-center justify-center text-xs font-bold text-[#242424] hover:bg-[#2563eb] hover:text-white transition-colors" aria-label="YouTube">YT</a>
                        @endif
                        @if (filled($site['social_x'] ?? null))
                            <a href="{{ $site['social_x'] }}" target="_blank" rel="noopener" class="size-9 rounded-full bg-white border border-black/[0.06] flex items-center justify-center text-xs font-bold text-[#242424] hover:bg-[#2563eb] hover:text-white transition-colors" aria-label="X">X</a>
                        @endif
                    </div>
                </div>

                <div>
                    <p class="text-[10px] uppercase tracking-[0.16em] text-[#9c9c9c] font-semibold mb-3">Navigation</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('case-studies.index') }}" class="px-4 py-2 rounded-full bg-white border border-black/[0.06] text-xs font-medium text-[#242424] hover:border-[#2563eb] transition-colors">• Études de cas</a>
                        <a href="{{ route('services') }}" class="px-4 py-2 rounded-full bg-white border border-black/[0.06] text-xs font-medium text-[#242424] hover:border-[#2563eb] transition-colors">• Services</a>
                        <a href="{{ route('courses.index') }}" class="px-4 py-2 rounded-full bg-white border border-black/[0.06] text-xs font-medium text-[#242424] hover:border-[#2563eb] transition-colors">• Formations</a>
                        <a href="{{ route('blog.index') }}" class="px-4 py-2 rounded-full bg-white border border-black/[0.06] text-xs font-medium text-[#242424] hover:border-[#2563eb] transition-colors">• Blog</a>
                        <a href="{{ route('about') }}" class="px-4 py-2 rounded-full bg-white border border-black/[0.06] text-xs font-medium text-[#242424] hover:border-[#2563eb] transition-colors">• À propos</a>
                    </div>
                </div>
            </div>

            <div class="mt-8 pt-5 border-t border-black/[0.06] flex flex-wrap items-center gap-x-5 gap-y-3 text-xs text-[#737373]">
                <a href="{{ route('legal.privacy') }}" class="hover:text-[#2563eb]">Confidentialité</a>
                <a href="{{ route('legal.cookies') }}" class="hover:text-[#2563eb]">Cookies</a>
                <a href="{{ route('legal.notices') }}" class="hover:text-[#2563eb]">Mentions légales</a>
                <a href="{{ route('legal.terms') }}" class="hover:text-[#2563eb]">Conditions d’utilisation</a>
                <button type="button" data-open-cookie-settings class="hover:text-[#2563eb]">Gérer mes cookies</button>
            </div>

            {{-- Giant Kora-Style Brand Wordmark (Clean Geometric Sans) --}}
            <div class="pt-8 sm:pt-10 flex flex-col sm:flex-row items-start sm:items-end justify-between gap-4">
                <span class="font-sans font-bold text-[clamp(4.5rem,13vw,10.5rem)] leading-[0.84] tracking-[-0.055em] text-[#2563eb] select-none">
                    zayn<span class="text-[#0d1118]">.</span>
                </span>
                <p class="pb-3 text-xs text-[#9c9c9c]">© {{ date('Y') }} Zayn LONDJI · Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    @livewireScripts
    <template id="optional-tracking-scripts">{!! $tracking->headHtml(request()) !!}{!! $tracking->bodyStartHtml(request()) !!}{!! $tracking->bodyEndHtml(request()) !!}</template>
    <section id="cookie-consent" class="fixed inset-x-3 bottom-3 z-[100] max-h-[calc(100vh-1.5rem)] overflow-y-auto overscroll-contain rounded-3xl border border-black/10 bg-white p-4 shadow-2xl sm:inset-x-auto sm:right-5 sm:bottom-5 sm:w-[min(30rem,calc(100vw-2.5rem))] sm:p-6" role="dialog" aria-labelledby="cookie-title" aria-describedby="cookie-description" hidden>
        <div class="flex items-start gap-3.5">
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-[#2563eb]/[0.08] text-[#2563eb] sm:size-12" aria-hidden="true">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.2 13.2A8.4 8.4 0 1 1 10.8 3.8c-.1 1.6 1.2 2.9 2.9 2.9.2 0 .5 0 .7-.1-.1 1.8 1.3 3.2 3.1 3.2.9 0 1.8-.3 2.4-.9.2 1.4.3 2.8.3 4.3Z" />
                    <circle cx="8.3" cy="9.5" r=".8" fill="currentColor" stroke="none" />
                    <circle cx="7.5" cy="14.3" r=".8" fill="currentColor" stroke="none" />
                    <circle cx="11.3" cy="17" r=".8" fill="currentColor" stroke="none" />
                </svg>
            </span>
            <div class="min-w-0 flex-1 pt-0.5">
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#2563eb]">Vos choix</p>
                <h2 id="cookie-title" class="mt-1 text-base font-bold leading-snug text-[#0d1118] sm:text-lg">{{ $site['legal_cookie_banner_title'] }}</h2>
            </div>
            <button type="button" data-close-cookie-settings class="grid size-10 shrink-0 place-items-center rounded-full bg-[#f5f5e9] text-[#0d1118] transition-colors hover:bg-[#e9e9dc] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563eb]" aria-label="Tout refuser et fermer">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12" /></svg>
            </button>
        </div>
        <p id="cookie-description" class="mt-3 text-[13px] leading-6 text-[#555] sm:text-sm">{{ $site['legal_cookie_banner_text'] }} <a href="{{ route('legal.cookies') }}" class="font-semibold text-[#2563eb] underline decoration-[#2563eb]/30 underline-offset-2">En savoir plus</a>.</p>
        <div class="mt-4 grid grid-cols-1 gap-2 sm:mt-5 sm:grid-cols-2">
            <button type="button" data-cookie-choice="accept" class="min-h-12 rounded-full bg-[#2563eb] px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#1d4ed8] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563eb]">Tout accepter</button>
            <button type="button" data-cookie-choice="reject" class="min-h-12 rounded-full border border-[#0d1118]/15 px-4 py-3 text-sm font-semibold text-[#0d1118] transition-colors hover:bg-[#f5f5e9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563eb]">Tout refuser</button>
        </div>
    </section>
    <script>
        (() => {
            const panel = document.getElementById('cookie-consent');
            const storageKey = 'zl_cookie_choice';
            const consentVersion = @js($cookieConsentVersion);
            const consentValidityDays = @js($cookieValidityDays);
            const consentRequired = @js($cookieConsentRequired);
            let trackingLoaded = false;
            const savedChoice = () => document.cookie.split('; ').find((item) => item.startsWith(storageKey + '='))?.split('=')[1];
            const hasCurrentConsent = () => savedChoice()?.startsWith(consentVersion + '-') === true;
            const showPanel = () => { panel.hidden = false; };
            const hidePanel = () => { panel.hidden = true; };
            const saveChoice = (choice) => {
                const previousChoice = savedChoice();
                document.cookie = `${storageKey}=${consentVersion}-${choice}; max-age=${consentValidityDays * 24 * 60 * 60}; path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
                hidePanel();
                if (choice === 'accepted') loadTracking();
                if (previousChoice?.endsWith('-accepted') && choice === 'rejected') location.reload();
            };
            const loadTracking = () => {
                if (trackingLoaded) return;
                trackingLoaded = true;
                const source = document.getElementById('optional-tracking-scripts');
                const activate = (node, parent) => {
                    if (node.nodeType === Node.ELEMENT_NODE && node.tagName === 'SCRIPT') {
                        const script = document.createElement('script');
                        [...node.attributes].forEach((attribute) => script.setAttribute(attribute.name, attribute.value));
                        script.textContent = node.textContent;
                        parent.appendChild(script);
                        return;
                    }
                    const copy = node.cloneNode(false);
                    parent.appendChild(copy);
                    [...node.childNodes].forEach((child) => activate(child, copy));
                };
                [...source.content.childNodes].forEach((node) => activate(node, document.body));
            };
            if (consentRequired && !hasCurrentConsent()) showPanel();
            if (consentRequired && savedChoice() === `${consentVersion}-accepted`) loadTracking();
            document.querySelectorAll('[data-cookie-choice]').forEach((button) => button.addEventListener('click', () => saveChoice(button.dataset.cookieChoice === 'accept' ? 'accepted' : 'rejected')));
            document.querySelectorAll('[data-open-cookie-settings]').forEach((button) => button.addEventListener('click', showPanel));
            document.querySelectorAll('[data-close-cookie-settings]').forEach((button) => button.addEventListener('click', () => saveChoice('rejected')));
        })();
    </script>
</body>
</html>
