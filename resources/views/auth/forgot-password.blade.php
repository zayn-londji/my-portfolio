@extends('layouts.app')

@section('title', 'Mot de passe oublié — Espace Membre | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <section class="pt-28 sm:pt-36 pb-20 px-4 sm:px-6 bg-[#f5f5e9] min-h-[82vh] flex items-center">
        <div class="max-w-[520px] w-full mx-auto">
            <div class="rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 shadow-lg">
                <div class="rounded-[26px] bg-white border border-black/[0.04] p-7 sm:p-10">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-[11px] font-semibold uppercase tracking-wider">
                        Récupération de compte
                    </div>
                    <h1 class="mt-4 text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#0d1118]">
                        Mot de passe oublié
                    </h1>
                    <p class="mt-2 text-sm text-[#616161]">
                        Indiquez votre adresse email membre. Nous vous enverrons un lien pour définir un nouveau mot de passe (valable aussi si vous vous êtes inscrit via Google).
                    </p>

                    @if (session('status'))
                        <div class="mt-5 rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-900 font-medium">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-5">
                        @csrf

                        <div>
                            <label for="email" class="block text-xs font-semibold text-[#242424] mb-1.5">Adresse email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                                   class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors"
                                   placeholder="vous@exemple.com">
                            @error('email')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="w-full py-3.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-sm font-semibold transition-colors cursor-pointer">
                            Envoyer le lien de réinitialisation
                        </button>
                    </form>

                    <div class="mt-6 text-center">
                        <a href="{{ route('login') }}" class="group inline-flex items-center gap-2 text-xs font-semibold text-[#616161] hover:text-[#2563eb] transition-colors">
                            <x-icon-arrow direction="left" class="size-3.5" />
                            <span>Retour à la connexion</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
