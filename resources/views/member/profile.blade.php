@extends('layouts.app')

@section('title', 'Mon profil — Espace Membre | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <section class="pt-28 sm:pt-36 pb-20 px-4 sm:px-6 bg-[#f5f5e9] min-h-[80vh]">
        <div class="max-w-[740px] mx-auto space-y-6">
            <a href="{{ route('member.dashboard') }}" class="group inline-flex items-center gap-2 text-xs font-semibold text-[#616161] hover:text-[#2563eb] transition-colors">
                <x-icon-arrow direction="left" class="size-3.5" />
                <span>Retour à mon espace</span>
            </a>

            <x-email-verification-banner />

            <div class="rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 shadow-lg">
                <div class="rounded-[26px] bg-white border border-black/[0.04] p-7 sm:p-10">
                    <h1 class="text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#0d1118]">Mon profil</h1>
                    <p class="mt-1.5 text-sm text-[#616161]">Mettez à jour vos coordonnées ou votre mot de passe.</p>

                    @if (session('status'))
                        <div class="mt-5 rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-900 font-medium">
                            {{ session('status') }}
                        </div>
                    @endif

                    @error('google')
                        <div class="mt-5 rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-700 font-medium">
                            {{ $message }}
                        </div>
                    @enderror

                    <form method="POST" action="{{ route('member.profile.update') }}" class="mt-7 space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-1.5">Nom complet</label>
                                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors">
                                @error('name')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-1.5">Email (identifiant)</label>
                                <input type="email" value="{{ $user->email }}" disabled
                                       class="w-full rounded-2xl bg-black/[0.04] border border-black/[0.06] px-4 py-3 text-sm text-[#737373]">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-1.5">Téléphone / WhatsApp</label>
                                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-1.5">Pays</label>
                                <input type="text" name="country" value="{{ old('country', $user->country) }}"
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors">
                            </div>
                        </div>

                        <div class="pt-5 border-t border-black/[0.06] space-y-4">
                            <div>
                                <h2 class="text-sm font-semibold text-[#0d1118]">
                                    {{ $user->hasPassword() ? 'Modifier le mot de passe (optionnel)' : 'Définir un mot de passe local (optionnel)' }}
                                </h2>
                                @if (! $user->hasPassword())
                                    <p class="mt-1 text-xs text-[#616161]">
                                        Vous vous connectez actuellement via Google. Ajoutez un mot de passe ici si vous souhaitez aussi vous connecter par email (requis pour dissocier Google).
                                    </p>
                                @endif
                            </div>

                            @if ($user->hasPassword())
                                <div>
                                    <label for="current_password" class="block text-xs font-semibold text-[#242424] mb-1.5">Mot de passe actuel</label>
                                    <input id="current_password" type="password" name="current_password" autocomplete="current-password"
                                           class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors"
                                           placeholder="Requis uniquement si vous changez de mot de passe">
                                    @error('current_password')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="password" class="block text-xs font-semibold text-[#242424] mb-1.5">Nouveau mot de passe (8 car. min)</label>
                                    <input id="password" type="password" name="password" autocomplete="new-password"
                                           class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors">
                                    @error('password')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="password_confirmation" class="block text-xs font-semibold text-[#242424] mb-1.5">Confirmer</label>
                                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"
                                           class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="px-7 py-3.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors cursor-pointer">
                            Enregistrer les modifications
                        </button>
                    </form>
                </div>
            </div>

            {{-- Méthodes de connexion & Sécurité --}}
            <div class="rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 shadow-lg">
                <div class="rounded-[26px] bg-white border border-black/[0.04] p-7 sm:p-10 space-y-6">
                    <div>
                        <span class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Sécurité</span>
                        <h2 class="mt-1 text-xl font-semibold tracking-[-0.025em] text-[#0d1118]">Méthodes de connexion</h2>
                        <p class="mt-1 text-xs text-[#616161]">Vérifiez le statut de votre email et gérez la liaison avec votre compte Google.</p>
                    </div>

                    {{-- Email status row --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl bg-[#f7f7ed] border border-black/[0.06] p-4 sm:p-5">
                        <div>
                            <p class="text-sm font-semibold text-[#0d1118]">Adresse email</p>
                            <p class="text-xs text-[#616161] mt-0.5">{{ $user->email }}</p>
                        </div>

                        @if ($user->hasVerifiedEmail())
                            <span class="inline-flex items-center gap-1.5 self-start sm:self-center px-3.5 py-1.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-semibold">
                                <span class="size-1.5 rounded-full bg-emerald-600"></span>
                                Vérifié
                            </span>
                        @else
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-semibold">
                                    <span class="size-1.5 rounded-full bg-amber-500"></span>
                                    En attente
                                </span>
                                <form method="POST" action="{{ route('verification.send') }}">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-[11px] font-semibold transition-colors cursor-pointer">
                                        Renvoyer le lien
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>

                    {{-- Google OAuth row --}}
                    @if (! $user->is_admin)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl bg-[#f7f7ed] border border-black/[0.06] p-4 sm:p-5">
                            <div class="space-y-0.5">
                                <p class="text-sm font-semibold text-[#0d1118]">Compte Google</p>
                                @if ($user->hasGoogleLinked())
                                    <p class="text-xs text-[#616161]">
                                        Lié{{ $user->google_linked_at ? ' le '.$user->google_linked_at->format('d/m/Y') : '' }}.
                                        @if (! $user->hasPassword())
                                            Définissez un mot de passe ci-dessus avant de pouvoir dissocier Google.
                                        @endif
                                    </p>
                                @else
                                    <p class="text-xs text-[#616161]">Connectez-vous en 1 clic sans saisir de mot de passe.</p>
                                @endif
                            </div>

                            @if ($user->hasGoogleLinked())
                                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-semibold">
                                        <span class="size-1.5 rounded-full bg-emerald-600"></span>
                                        Connecté
                                    </span>
                                    <form method="POST" action="{{ route('member.profile.google.unlink') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            @disabled(! $user->canDisconnectGoogle())
                                            class="px-4 py-2 rounded-full border text-[11px] font-semibold transition-colors {{ $user->canDisconnectGoogle() ? 'bg-white hover:bg-red-50 border-red-200 text-red-700 cursor-pointer' : 'bg-black/[0.04] border-black/[0.08] text-[#8a8a8a] cursor-not-allowed' }}"
                                        >
                                            Dissocier Google
                                        </button>
                                    </form>
                                </div>
                            @else
                                <div class="w-full sm:w-auto shrink-0">
                                    <x-google-auth-button label="Associer Google" class="sm:w-auto !py-2.5 !px-5 !text-xs" />
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
