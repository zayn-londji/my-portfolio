@php
    $site = \App\Models\SiteSetting::allKeyed();
    $whatsappGroup = $site['whatsapp_group_url'] ?? '';
    $socials = array_filter([
        'Facebook' => $site['social_facebook'] ?? '',
        'LinkedIn' => $site['social_linkedin'] ?? '',
        'YouTube' => $site['social_youtube'] ?? '',
        'Instagram' => $site['social_instagram'] ?? '',
    ]);
@endphp

<div class="rounded-[30px] bg-[#0d1118] text-white p-6 sm:p-8 relative overflow-hidden shadow-xl">
    <div class="pointer-events-none absolute -top-20 -right-10 w-72 h-72 rounded-full bg-emerald-500/15 blur-[90px]"></div>

    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="max-w-2xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-semibold uppercase tracking-wider">
                Communauté &amp; Entraide
            </span>
            <h3 class="mt-3 text-xl sm:text-2xl font-semibold tracking-tight">
                Restons connectés : rejoignez le groupe WhatsApp &amp; nos réseaux !
            </h3>
            <p class="mt-2 text-xs sm:text-sm text-white/70 leading-relaxed">
                Posez vos questions entre membres, recevez les nouveaux supports en avant-première et suivez nos analyses sur Facebook, LinkedIn, YouTube et Instagram.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if (filled($whatsappGroup))
                <a href="{{ $whatsappGroup }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-emerald-500 hover:bg-emerald-400 text-[#0d1118] text-xs font-bold transition-colors shadow-md">
                    <span>Rejoindre le groupe WhatsApp →</span>
                </a>
            @else
                <a href="{{ route('contact') }}"
                   class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-emerald-500 hover:bg-emerald-400 text-[#0d1118] text-xs font-bold transition-colors shadow-md">
                    <span>Rejoindre le groupe WhatsApp →</span>
                </a>
            @endif

            @foreach ($socials as $label => $url)
                <a href="{{ $url }}" target="_blank" rel="noopener"
                   class="px-4 py-2.5 rounded-full bg-white/10 hover:bg-[#2563eb] border border-white/10 text-xs font-semibold text-white transition-colors">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>
</div>
