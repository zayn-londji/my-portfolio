@extends('layouts.app')

@section('title', 'Lien expiré ou indisponible — zaynlondji.com')
@section('meta_robots', 'noindex, nofollow, noarchive')
@section('meta_description', 'Ce lien de partage privé n’est plus actif.')

@section('content')
    <section class="min-h-[75vh] flex items-center justify-center px-4 pt-32 pb-20 bg-[#f5f5e9]">
        <div class="w-full max-w-[480px] rounded-[28px] bg-white border border-black/[0.06] p-8 sm:p-10 text-center shadow-xl">
            <div class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold uppercase tracking-[0.08em] mb-5">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Lien {{ isset($shareLink) && ! $shareLink->is_active ? 'révoqué' : 'expiré' }}</span>
            </div>

            <h1 class="text-2xl font-semibold tracking-[-0.03em] text-[#0d1118]">
                Ce lien de partage n’est plus actif
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-[#52525b]">
                Pour des raisons de confidentialité, l’accès à ce CV a expiré ou été désactivé.
                N’hésitez pas à demander un lien à jour ou à découvrir le portfolio complet.
            </p>

            <div class="mt-7 flex flex-wrap items-center justify-center gap-2.5">
                <a href="{{ route('contact') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs sm:text-sm font-semibold transition-colors">
                    <span>Demander un nouveau lien</span>
                    <x-icon-arrow direction="up-right" class="size-3.5" />
                </a>
                <a href="{{ route('home') }}" class="inline-flex items-center px-5 py-2.5 rounded-full bg-[#f5f5e9] hover:bg-[#e8e8dc] border border-black/[0.08] text-[#0d1118] text-xs sm:text-sm font-semibold transition-colors">
                    Visiter zaynlondji.com
                </a>
            </div>
        </div>
    </section>
@endsection
