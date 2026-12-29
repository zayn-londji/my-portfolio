@extends('layouts.app')

@section('title', 'Connexion — Espace Membre | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <section class="pt-28 sm:pt-36 pb-20 px-4 sm:px-6 bg-[#f5f5e9] min-h-[82vh] flex items-center">
        <div class="max-w-[520px] w-full mx-auto">
            <div class="rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 shadow-lg">
                <div class="rounded-[26px] bg-white border border-black/[0.04] p-7 sm:p-10">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-[11px] font-semibold uppercase tracking-wider">
                        Espace Membre
                    </div>
                    <h1 class="mt-4 text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#0d1118]">
                        Connexion à votre espace
                    </h1>
                    <p class="mt-2 text-sm text-[#616161]">
                        Accédez à vos formations gratuites &amp; payantes, vos dossiers Premium et votre suivi de progression.
                    </p>

                    <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-5">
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

                        <div>
                            <label for="password" class="block text-xs font-semibold text-[#242424] mb-1.5">Mot de passe</label>
                            <input id="password" type="password" name="password" required autocomplete="current-password"
                                   class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors"
                                   placeholder="••••••••">
                        </div>

                        <label class="inline-flex items-center gap-2.5 text-xs text-[#616161] cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-black/20 text-[#2563eb] focus:ring-[#2563eb]">
                            <span>Rester connecté</span>
                        </label>

                        <button type="submit" class="w-full py-3.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-sm font-semibold transition-colors cursor-pointer">
                            Se connecter
                        </button>
                    </form>

                    <p class="mt-6 text-center text-xs text-[#616161]">
                        Pas encore de compte ?
                        <a href="{{ route('register') }}" class="font-semibold text-[#2563eb] hover:underline">
                            Créer un compte gratuit
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
