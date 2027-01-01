@extends('layouts.app')

@section('title', 'Créer un compte — Espace Membre | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <section class="pt-28 sm:pt-36 pb-20 px-4 sm:px-6 bg-[#f5f5e9] min-h-[82vh] flex items-center">
        <div class="max-w-[540px] w-full mx-auto">
            <div class="rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 shadow-lg">
                <div class="rounded-[26px] bg-white border border-black/[0.04] p-7 sm:p-10">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-[11px] font-semibold uppercase tracking-wider">
                        Inscription gratuite
                    </div>
                    <h1 class="mt-4 text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#0d1118]">
                        Créer votre espace membre
                    </h1>
                    <p class="mt-2 text-sm text-[#616161]">
                        Rejoignez les formations gratuites en 1 clic et retrouvez tous vos contenus au même endroit.
                    </p>

                    @error('google')
                        <div class="mt-5 rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-700 font-medium">
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="mt-7">
                        <x-google-auth-button label="S’inscrire avec Google" />
                    </div>

                    <div class="my-6 flex items-center gap-3 text-[11px] uppercase tracking-wider text-[#737373]">
                        <span class="h-px flex-1 bg-black/[0.08]"></span>
                        <span>ou créer un compte par email</span>
                        <span class="h-px flex-1 bg-black/[0.08]"></span>
                    </div>

                    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label for="name" class="block text-xs font-semibold text-[#242424] mb-1.5">Nom complet</label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                                   class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors"
                                   placeholder="ex. Samuel Eto’o">
                            @error('name')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold text-[#242424] mb-1.5">Adresse email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                                   class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors"
                                   placeholder="vous@exemple.com">
                            @error('email')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="country" class="block text-xs font-semibold text-[#242424] mb-1.5">Pays (optionnel)</label>
                            <input id="country" type="text" name="country" value="{{ old('country') }}"
                                   class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors"
                                   placeholder="ex. Cameroun, France, Côte d’Ivoire…">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="password" class="block text-xs font-semibold text-[#242424] mb-1.5">Mot de passe (8 car. min)</label>
                                <input id="password" type="password" name="password" required
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors">
                                @error('password')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-[#242424] mb-1.5">Confirmer</label>
                                <input id="password_confirmation" type="password" name="password_confirmation" required
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors">
                            </div>
                        </div>

                        <button type="submit" class="mt-2 w-full py-3.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-sm font-semibold transition-colors cursor-pointer">
                            Créer mon compte gratuitement
                        </button>
                        <p class="text-center text-[11px] text-[#737373]">
                            Un lien de confirmation sera envoyé à votre adresse email.
                        </p>
                    </form>

                    <p class="mt-6 text-center text-xs text-[#616161]">
                        Déjà inscrit ?
                        <a href="{{ route('login') }}" class="font-semibold text-[#2563eb] hover:underline">
                            Se connecter
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
