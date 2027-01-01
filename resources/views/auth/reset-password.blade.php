@extends('layouts.app')

@section('title', 'Nouveau mot de passe — Espace Membre | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <section class="pt-28 sm:pt-36 pb-20 px-4 sm:px-6 bg-[#f5f5e9] min-h-[82vh] flex items-center">
        <div class="max-w-[520px] w-full mx-auto">
            <div class="rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 shadow-lg">
                <div class="rounded-[26px] bg-white border border-black/[0.04] p-7 sm:p-10">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-[11px] font-semibold uppercase tracking-wider">
                        Sécurité
                    </div>
                    <h1 class="mt-4 text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#0d1118]">
                        Définir un nouveau mot de passe
                    </h1>
                    <p class="mt-2 text-sm text-[#616161]">
                        Choisissez un mot de passe d’au moins 8 caractères pour sécuriser votre espace membre.
                    </p>

                    <form method="POST" action="{{ route('password.update') }}" class="mt-7 space-y-4">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">

                        <div>
                            <label for="email" class="block text-xs font-semibold text-[#242424] mb-1.5">Adresse email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email"
                                   class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors">
                            @error('email')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-semibold text-[#242424] mb-1.5">Nouveau mot de passe (8 car. min)</label>
                            <input id="password" type="password" name="password" required autocomplete="new-password" autofocus
                                   class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors">
                            @error('password')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold text-[#242424] mb-1.5">Confirmer le mot de passe</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                                   class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors">
                        </div>

                        <button type="submit" class="mt-2 w-full py-3.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-sm font-semibold transition-colors cursor-pointer">
                            Enregistrer mon nouveau mot de passe
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
