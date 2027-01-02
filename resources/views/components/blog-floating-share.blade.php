@props(['post', 'url', 'preferredHost' => 'zaynlondji.com', 'hasToc' => false])

@php
    $shareTitle = (string) $post->title;
    $encodedUrl = rawurlencode($url);
    $encodedTitle = rawurlencode($shareTitle);
    $linkedinUrl = 'https://www.linkedin.com/sharing/share-offsite/?url='.$encodedUrl;
    $whatsappUrl = 'https://api.whatsapp.com/send?text='.rawurlencode($shareTitle.' — '.$url);
    $xUrl = 'https://x.com/intent/tweet?url='.$encodedUrl.'&text='.$encodedTitle;
    $emailUrl = 'mailto:?subject='.$encodedTitle.'&body='.rawurlencode($shareTitle."\n\n".$url);
    $preferredSourceUrl = 'https://www.google.com/preferences/source?q='.rawurlencode($preferredHost);
    $rssUrl = route('seo.rss');
    $circumference = 87.96; // 2 * pi * 14
@endphp

<div
    x-data="{
        visible: false,
        copied: false,
        progress: 0,
        canNativeShare: false,
        url: @js($url),
        title: @js($shareTitle),
        init() {
            this.canNativeShare = typeof navigator !== 'undefined' && typeof navigator.share === 'function';
            const update = () => {
                const doc = document.documentElement;
                const scrollable = doc.scrollHeight - window.innerHeight;
                this.progress = scrollable > 0 ? Math.min(100, Math.max(0, (window.scrollY / scrollable) * 100)) : 0;
                const distFromBottom = scrollable - window.scrollY;
                this.visible = window.scrollY > 280 && distFromBottom > 120;
            };
            window.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update, { passive: true });
            update();
        },
        copyLink() {
            const done = () => {
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2200);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(this.url).then(done).catch(() => this.fallbackCopy(done));
            } else {
                this.fallbackCopy(done);
            }
        },
        fallbackCopy(done) {
            const el = document.createElement('textarea');
            el.value = this.url;
            el.setAttribute('readonly', '');
            el.style.position = 'fixed';
            el.style.opacity = '0';
            document.body.appendChild(el);
            el.select();
            try {
                document.execCommand('copy');
                done();
            } catch (e) {}
            document.body.removeChild(el);
        },
        nativeShare() {
            if (navigator.share) {
                navigator.share({ title: this.title, url: this.url }).catch(() => {});
            }
        },
        scrollToToc() {
            const target = document.getElementById('article-toc');
            if (target) {
                const top = target.getBoundingClientRect().top + window.scrollY - 96;
                window.scrollTo({ top, behavior: 'smooth' });
            }
        },
        scrollTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }"
    class="print:hidden"
>
    {{-- Desktop Vertical Floating Dock --}}
    <aside
        aria-label="Partage et outils de lecture"
        x-show="visible"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 -translate-x-4 scale-95"
        x-transition:enter-end="opacity-100 translate-x-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-x-0 scale-100"
        x-transition:leave-end="opacity-0 -translate-x-4 scale-95"
        class="hidden xl:flex fixed left-5 2xl:left-8 top-1/2 -translate-y-1/2 z-40 print:hidden"
    >
        <div class="rounded-full bg-[#0d1118]/92 backdrop-blur-xl border border-white/15 shadow-[0_18px_48px_rgba(13,17,24,0.34)] p-2 flex flex-col items-center gap-1.5">
            <a href="{{ $linkedinUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Partager sur LinkedIn" title="Partager sur LinkedIn" class="size-10 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/12 transition-colors">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3A2 2 0 0 1 21 5v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z"/></svg>
            </a>

            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Partager sur WhatsApp" title="Partager sur WhatsApp" class="size-10 rounded-full flex items-center justify-center text-white/80 hover:text-emerald-300 hover:bg-white/12 transition-colors">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.42a8.225 8.225 0 0 1 2.41 5.83c0 4.54-3.7 8.23-8.24 8.23-1.48 0-2.93-.39-4.19-1.15l-.3-.17-3.12.82.83-3.04-.2-.32a8.188 8.188 0 0 1-1.26-4.38c.01-4.54 3.7-8.24 8.25-8.24M8.53 7.33c-.16 0-.43.06-.66.31-.22.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.72 2.63 4.18 3.69.58.25 1.04.4 1.39.51.58.19 1.12.16 1.54.1.47-.07 1.44-.59 1.65-1.16.2-.57.2-1.06.14-1.16-.06-.1-.22-.16-.47-.28-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.39-1.72-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.49-.41-.42-.56-.43Z"/></svg>
            </a>

            <a href="{{ $xUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Partager sur X" title="Partager sur X" class="size-10 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/12 transition-colors">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
            </a>

            <a href="{{ $emailUrl }}" aria-label="Partager par e-mail" title="Partager par e-mail" class="size-10 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/12 transition-colors">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            </a>

            <button type="button" @click="copyLink()" :aria-label="copied ? 'Lien copié' : 'Copier le lien'" :title="copied ? 'Lien copié' : 'Copier le lien'" class="relative size-10 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/12 transition-colors cursor-pointer">
                <svg x-show="!copied" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                <svg x-show="copied" x-cloak class="size-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                <span x-show="copied" x-cloak x-transition class="absolute left-12 px-2.5 py-1 rounded-full bg-emerald-500 text-white text-[10px] font-semibold whitespace-nowrap shadow-lg">Copié</span>
            </button>

            <span class="h-px w-5 bg-white/15 my-0.5" aria-hidden="true"></span>

            <a href="{{ $preferredSourceUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Ajouter à vos sources préférées Google" title="Ajouter à vos sources préférées Google" class="size-10 rounded-full flex items-center justify-center bg-[#2563eb]/20 text-[#93c5fd] hover:bg-[#2563eb] hover:text-white transition-colors">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.25l2.92 5.91 6.53.95-4.72 4.6 1.11 6.5L12 17.14l-5.84 3.07 1.11-6.5-4.72-4.6 6.53-.95L12 2.25z"/></svg>
            </a>

            <a href="{{ $rssUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Flux RSS du blog" title="Flux RSS du blog" class="size-10 rounded-full flex items-center justify-center text-white/80 hover:text-amber-300 hover:bg-white/12 transition-colors">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/></svg>
            </a>

            <span class="h-px w-5 bg-white/15 my-0.5" aria-hidden="true"></span>

            @if ($hasToc)
                <button type="button" @click="scrollToToc()" aria-label="Aller au sommaire" title="Aller au sommaire" class="size-10 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/12 transition-colors cursor-pointer">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                </button>
            @endif

            <button type="button" @click="scrollTop()" aria-label="Retour en haut" title="Retour en haut" class="relative size-10 rounded-full flex items-center justify-center text-white/85 hover:text-white hover:bg-white/10 transition-colors cursor-pointer">
                <svg class="absolute inset-0 size-10 -rotate-90 pointer-events-none" viewBox="0 0 36 36" aria-hidden="true">
                    <circle cx="18" cy="18" r="14" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="2"/>
                    <circle cx="18" cy="18" r="14" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-dasharray="{{ $circumference }}" :stroke-dashoffset="{{ $circumference }} - ({{ $circumference }} * progress / 100)"/>
                </svg>
                <svg class="relative size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
            </button>
        </div>
    </aside>

    {{-- Mobile & Tablet Bottom Floating Dock --}}
    <div
        x-show="visible"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-6 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-6 scale-95"
        class="xl:hidden fixed bottom-4 inset-x-3 sm:inset-x-auto sm:bottom-5 sm:left-1/2 sm:-translate-x-1/2 z-40 print:hidden"
    >
        <div class="rounded-full bg-[#0d1118]/92 backdrop-blur-xl border border-white/15 shadow-[0_16px_48px_rgba(13,17,24,0.35)] p-1.5 flex items-center justify-between sm:justify-center gap-1 max-w-full overflow-x-auto no-scrollbar">
            <a href="{{ $linkedinUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Partager sur LinkedIn" class="min-h-[40px] min-w-[40px] rounded-full flex items-center justify-center text-white/85 hover:bg-white/12 transition-colors shrink-0">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3A2 2 0 0 1 21 5v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z"/></svg>
            </a>

            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Partager sur WhatsApp" class="min-h-[40px] min-w-[40px] rounded-full flex items-center justify-center text-white/85 hover:text-emerald-300 hover:bg-white/12 transition-colors shrink-0">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.42a8.225 8.225 0 0 1 2.41 5.83c0 4.54-3.7 8.23-8.24 8.23-1.48 0-2.93-.39-4.19-1.15l-.3-.17-3.12.82.83-3.04-.2-.32a8.188 8.188 0 0 1-1.26-4.38c.01-4.54 3.7-8.24 8.25-8.24M8.53 7.33c-.16 0-.43.06-.66.31-.22.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.72 2.63 4.18 3.69.58.25 1.04.4 1.39.51.58.19 1.12.16 1.54.1.47-.07 1.44-.59 1.65-1.16.2-.57.2-1.06.14-1.16-.06-.1-.22-.16-.47-.28-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.39-1.72-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.49-.41-.42-.56-.43Z"/></svg>
            </a>

            <a href="{{ $xUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Partager sur X" class="min-h-[40px] min-w-[40px] rounded-full flex items-center justify-center text-white/85 hover:bg-white/12 transition-colors shrink-0">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
            </a>

            <button type="button" @click="copyLink()" :aria-label="copied ? 'Lien copié' : 'Copier le lien'" class="min-h-[40px] min-w-[40px] rounded-full flex items-center justify-center text-white/85 hover:bg-white/12 transition-colors cursor-pointer shrink-0">
                <svg x-show="!copied" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                <svg x-show="copied" x-cloak class="size-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            </button>

            <button type="button" x-show="canNativeShare" x-cloak @click="nativeShare()" aria-label="Partager" class="min-h-[40px] min-w-[40px] rounded-full flex items-center justify-center text-white/85 hover:bg-white/12 transition-colors cursor-pointer shrink-0">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
            </button>

            <span class="h-5 w-px bg-white/15 mx-0.5 shrink-0" aria-hidden="true"></span>

            <a href="{{ $preferredSourceUrl }}" target="_blank" rel="noopener noreferrer" class="min-h-[40px] px-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-[11px] font-semibold inline-flex items-center gap-1.5 whitespace-nowrap transition-colors shrink-0">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.25l2.92 5.91 6.53.95-4.72 4.6 1.11 6.5L12 17.14l-5.84 3.07 1.11-6.5-4.72-4.6 6.53-.95L12 2.25z"/></svg>
                <span>Source Google</span>
            </a>

            <button type="button" @click="scrollTop()" aria-label="Retour en haut" class="min-h-[40px] min-w-[40px] rounded-full flex items-center justify-center text-white/85 hover:bg-white/12 transition-colors cursor-pointer shrink-0">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
            </button>
        </div>
    </div>
</div>
