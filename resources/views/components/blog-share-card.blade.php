@props(['post', 'url', 'preferredHost' => 'zaynlondji.com'])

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
@endphp

<section
    aria-label="Partager et suivre le blog"
    class="rounded-[24px] sm:rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-2 sm:p-3.5 shadow-sm print:hidden"
    x-data="{
        copied: false,
        url: @js($url),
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
        }
    }"
>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
        {{-- Left Column: Share Actions --}}
        <div class="lg:col-span-7 rounded-[20px] sm:rounded-[26px] bg-white border border-black/[0.04] p-6 sm:p-8 flex flex-col justify-between gap-5">
            <div>
                <p class="text-[11px] uppercase tracking-[0.16em] text-[#2563eb] font-bold">Partage utile</p>
                <h2 class="mt-1.5 text-xl sm:text-2xl font-semibold tracking-[-0.025em] text-[#0d1118]">
                    Partager cet article
                </h2>
                <p class="mt-2 text-sm text-[#616161] leading-relaxed">
                    Ce contenu peut aider un collègue ou un dirigeant ? Envoyez-le en un clic ou gardez-le en PDF.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ $linkedinUrl }}" target="_blank" rel="noopener noreferrer" class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#f7f7ed] hover:bg-[#0d1118] text-[#0d1118] hover:text-white border border-black/[0.06] text-xs font-semibold transition-colors">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3A2 2 0 0 1 21 5v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z"/></svg>
                    <span>LinkedIn</span>
                </a>

                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#f7f7ed] hover:bg-emerald-600 text-[#0d1118] hover:text-white border border-black/[0.06] text-xs font-semibold transition-colors">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2m.01 1.67c2.2 0 4.26.86 5.82 2.42a8.225 8.225 0 0 1 2.41 5.83c0 4.54-3.7 8.23-8.24 8.23-1.48 0-2.93-.39-4.19-1.15l-.3-.17-3.12.82.83-3.04-.2-.32a8.188 8.188 0 0 1-1.26-4.38c.01-4.54 3.7-8.24 8.25-8.24M8.53 7.33c-.16 0-.43.06-.66.31-.22.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.72 2.63 4.18 3.69.58.25 1.04.4 1.39.51.58.19 1.12.16 1.54.1.47-.07 1.44-.59 1.65-1.16.2-.57.2-1.06.14-1.16-.06-.1-.22-.16-.47-.28-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.39-1.72-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.49-.41-.42-.56-.43Z"/></svg>
                    <span>WhatsApp</span>
                </a>

                <a href="{{ $xUrl }}" target="_blank" rel="noopener noreferrer" class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#f7f7ed] hover:bg-[#0d1118] text-[#0d1118] hover:text-white border border-black/[0.06] text-xs font-semibold transition-colors">
                    <svg class="size-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                    <span>X</span>
                </a>

                <a href="{{ $emailUrl }}" class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#f7f7ed] hover:bg-[#0d1118] text-[#0d1118] hover:text-white border border-black/[0.06] text-xs font-semibold transition-colors">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    <span>E-mail</span>
                </a>

                <button type="button" @click="copyLink()" class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-full border text-xs font-semibold transition-colors cursor-pointer" :class="copied ? 'bg-emerald-600 border-emerald-600 text-white' : 'bg-[#f7f7ed] hover:bg-[#2563eb] border-black/[0.06] text-[#0d1118] hover:text-white'">
                    <svg x-show="!copied" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                    <svg x-show="copied" x-cloak class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    <span x-text="copied ? 'Lien copié !' : 'Copier le lien'">Copier le lien</span>
                </button>

                <button type="button" @click="window.print()" class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white hover:bg-[#0d1118] text-[#0d1118] hover:text-white border border-black/10 text-xs font-semibold transition-colors cursor-pointer">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>
                    <span>Imprimer / PDF</span>
                </button>
            </div>
        </div>

        {{-- Right Column: Google Preferred Sources + RSS --}}
        <div class="lg:col-span-5 rounded-[20px] sm:rounded-[26px] bg-[#0d1118] text-white p-6 sm:p-8 relative overflow-hidden flex flex-col justify-between gap-5">
            <div class="pointer-events-none absolute -top-16 -right-12 w-48 h-48 rounded-full bg-[#2563eb]/30 blur-[80px]"></div>

            <div class="relative z-10">
                <p class="text-[11px] uppercase tracking-[0.16em] text-[#93c5fd] font-bold">Ne rien manquer</p>
                <h3 class="mt-1.5 text-lg sm:text-xl font-semibold tracking-[-0.02em] leading-snug">
                    Ajoutez Zayn LONDJI à vos sources préférées
                </h3>
                <p class="mt-2 text-xs sm:text-sm text-white/70 leading-relaxed">
                    Retrouvez mes analyses SEO, web &amp; IA en priorité sur Google, ou suivez le blog via RSS.
                </p>
            </div>

            <div class="relative z-10 flex flex-wrap items-center gap-2.5">
                <a href="{{ $preferredSourceUrl }}" target="_blank" rel="noopener noreferrer" class="group min-h-[42px] inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold transition-colors">
                    <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.25l2.92 5.91 6.53.95-4.72 4.6 1.11 6.5L12 17.14l-5.84 3.07 1.11-6.5-4.72-4.6 6.53-.95L12 2.25z"/></svg>
                    <span>Ajouter à vos sources préférées</span>
                    <x-icon-arrow direction="up-right" class="size-3.5" />
                </a>

                <a href="{{ $rssUrl }}" target="_blank" rel="noopener noreferrer" class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/10 text-white text-xs font-semibold transition-colors">
                    <svg class="size-3.5 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/></svg>
                    <span>Flux RSS</span>
                </a>
            </div>
        </div>
    </div>
</section>
