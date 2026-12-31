@php
    $site = \App\Models\SiteSetting::allKeyed();
    $siteName = $site['site_name'] ?: 'Zayn LONDJI';
    $metaTitle = trim($__env->yieldContent('title')) ?: ('Proposition stratégique | '.$siteName);
    $metaDescription = trim($__env->yieldContent('meta_description')) ?: ('Présentation stratégique privée préparée par '.$siteName.'.');
    $ogImage = asset('images/brand/og-default.png');
    $clientBadge = trim($__env->yieldContent('client_badge'));
    $isPreview = (bool) ($isPreview ?? false);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <meta name="theme-color" content="#0d1118">

    <meta property="og:locale" content="fr_FR">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon-bleu.svg') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/brand/apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Syne:wght@700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#f5f5e9] text-[#0d1118] antialiased selection:bg-[#2563eb] selection:text-white overflow-x-clip">
    @if ($isPreview)
        <div class="bg-[#2563eb] text-white text-center text-[11px] sm:text-xs font-semibold py-2 px-4 sticky top-0 z-[60]">
            Mode aperçu administrateur — les ouvertures et clics ne sont pas comptabilisés.
        </div>
    @endif

    {{-- Minimal Private Kora Floating Pill Header --}}
    <header class="{{ $isPreview ? 'top-12 sm:top-14' : 'top-3.5 sm:top-5' }} fixed inset-x-0 z-50 px-3 sm:px-5 pointer-events-none">
        <div class="max-w-[960px] mx-auto flex items-center justify-between gap-3">
            <div class="pointer-events-auto inline-flex items-center gap-3 px-4 py-2 rounded-full bg-[#f7f7ed]/95 backdrop-blur-md border border-white/80 shadow-[0_6px_24px_rgba(13,17,24,0.10),inset_0_1px_0_rgba(255,255,255,0.9)]">
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="font-display text-lg font-extrabold tracking-tight text-[#0d1118] leading-none" aria-label="{{ $siteName }}">
                    ZL<span class="text-[#2563eb]">.</span>
                </a>
                @if ($clientBadge !== '')
                    <span class="h-3.5 w-px bg-[#0d1118]/15"></span>
                    <span class="text-[11px] sm:text-xs font-semibold text-[#0d1118]/75 truncate max-w-[160px] sm:max-w-[260px]">
                        {{ $clientBadge }}
                    </span>
                @endif
            </div>

            <div class="pointer-events-auto inline-flex items-center gap-1.5 px-3 py-2 rounded-full bg-[#0d1118]/92 backdrop-blur-md text-white text-[11px] font-semibold shadow-lg">
                <span class="size-1.5 rounded-full bg-[#60a5fa]"></span>
                <span>Document privé</span>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="bg-[#f5f5e9] border-t border-[#0d1118]/8 py-10 px-4 sm:px-6 pb-28 sm:pb-12">
        <div class="max-w-[960px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
            <div class="flex items-center gap-2.5">
                <span class="font-display text-base font-extrabold tracking-tight text-[#0d1118]">ZL<span class="text-[#2563eb]">.</span></span>
                <span class="text-xs text-[#0d1118]/60">Proposition stratégique confidentielle · {{ $siteName }}</span>
            </div>
            <p class="text-[11px] text-[#0d1118]/50">
                Ce lien est privé et non référencé sur les moteurs de recherche.
            </p>
        </div>
    </footer>

    @stack('scripts')
    @livewireScripts
</body>
</html>
