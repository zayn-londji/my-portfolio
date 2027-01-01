@extends('layouts.app')

@section('title', 'Confirmer votre email — Espace Membre | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <section class="pt-28 sm:pt-36 pb-20 px-4 sm:px-6 bg-[#f5f5e9] min-h-[82vh] flex items-center">
        <div class="max-w-[540px] w-full mx-auto">
            <div class="rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 shadow-lg">
                <div class="rounded-[26px] bg-white border border-black/[0.04] p-7 sm:p-10">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-semibold uppercase tracking-wider">
                        Vérification requise
                    </div>
                    <h1 class="mt-4 text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#0d1118]">
                        Confirmez votre adresse email
                    </h1>
                    <p class="mt-3 text-sm text-[#616161] leading-relaxed">
                        Nous avons envoyé un lien de confirmation à <strong class="text-[#0d1118]">{{ auth()->user()->email }}</strong>.
                        Cliquez dessus pour débloquer l’inscription aux formations gratuites, le téléchargement des supports, les commandes connectées et vos outils privés.
                    </p>

                    @if (session('status'))
                        <div class="mt-5 rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-900 font-medium">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="mt-5 rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 font-medium">
                            {{ session('warning') }}
                        </div>
                    @endif

                    <div class="mt-7 flex flex-col gap-3">
                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <button type="submit" class="w-full py-3.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-sm font-semibold transition-colors cursor-pointer">
                                Renvoyer le lien de confirmation
                            </button>
                        </form>

                        <a href="{{ route('member.dashboard') }}" class="group w-full inline-flex items-center justify-center gap-2 py-3 rounded-full bg-[#f7f7ed] hover:bg-black/[0.06] text-[#0d1118] text-xs font-semibold transition-colors">
                            <x-icon-arrow direction="left" class="size-3.5" />
                            <span>Retour à mon espace</span>
                        </a>
                    </div>

                    <div class="mt-6 pt-5 border-t border-black/[0.06] flex items-center justify-between gap-4 text-xs text-[#616161]">
                        <span>Mauvaise adresse ?</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="font-semibold text-red-600 hover:underline cursor-pointer">
                                Se déconnecter
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
