@extends('layouts.proposal')

@section('title', 'Lien expiré | Zayn LONDJI')
@section('meta_description', 'Cette proposition privée n’est plus accessible.')

@section('content')
    <section class="min-h-[75vh] pt-28 pb-16 px-4 flex items-center justify-center">
        <div class="w-full max-w-[460px] rounded-[30px] bg-white border border-[#0d1118]/8 p-7 sm:p-9 text-center shadow-[0_14px_40px_rgba(13,17,24,0.06)]">
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-[11px] font-bold">
                Lien expiré ou désactivé
            </span>
            <h1 class="mt-4 text-2xl font-semibold tracking-[-0.025em] text-[#0d1118]">
                Cette proposition n’est plus active
            </h1>
            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-[#0d1118]/65">
                Si vous souhaitez consulter une version actualisée, répondez simplement à notre échange WhatsApp ou utilisez la page contact.
            </p>
            <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                @php
                    $waUrl = $proposal->buildClientWhatsappUrl(null, 'Bonjour Zayn, le lien de ma proposition semble expiré. Pouvez-vous me renvoyer un accès à jour ?');
                @endphp
                @if ($waUrl)
                    <a
                        href="{{ $waUrl }}"
                        class="group w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[46px] px-5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs sm:text-sm font-semibold transition-colors"
                    >
                        <span>Demander un nouveau lien</span>
                        <x-icon-arrow direction="up-right" class="size-3.5" />
                    </a>
                @endif
                <a
                    href="{{ route('contact') }}"
                    class="w-full sm:w-auto inline-flex items-center justify-center min-h-[46px] px-5 rounded-full bg-[#f5f5e9] hover:bg-[#ececd9] text-[#0d1118] text-xs sm:text-sm font-semibold transition-colors"
                >
                    Page contact
                </a>
            </div>
        </div>
    </section>
@endsection
