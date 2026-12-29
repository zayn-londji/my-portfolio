@extends('layouts.app')

@section('title', 'Mon profil — Espace Membre | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <section class="pt-28 sm:pt-36 pb-20 px-4 sm:px-6 bg-[#f5f5e9] min-h-[80vh]">
        <div class="max-w-[680px] mx-auto">
            <a href="{{ route('member.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-[#616161] hover:text-[#2563eb] mb-6">
                ← Retour à mon espace
            </a>

            <div class="rounded-[34px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 shadow-lg">
                <div class="rounded-[26px] bg-white border border-black/[0.04] p-7 sm:p-10">
                    <h1 class="text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#0d1118]">Mon profil</h1>
                    <p class="mt-1.5 text-sm text-[#616161]">Mettez à jour vos coordonnées ou votre mot de passe.</p>

                    @if (session('status'))
                        <div class="mt-5 rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-900 font-medium">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('member.profile.update') }}" class="mt-7 space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-1.5">Nom complet</label>
                                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118]">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-1.5">Email (identifiant)</label>
                                <input type="email" value="{{ $user->email }}" disabled
                                       class="w-full rounded-2xl bg-black/[0.04] border border-black/[0.06] px-4 py-3 text-sm text-[#737373]">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-1.5">Téléphone / WhatsApp</label>
                                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118]">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-1.5">Pays</label>
                                <input type="text" name="country" value="{{ old('country', $user->country) }}"
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118]">
                            </div>
                        </div>

                        <div class="pt-4 border-t border-black/[0.06] grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-1.5">Nouveau mot de passe (optionnel)</label>
                                <input type="password" name="password"
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118]">
                                @error('password')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-1.5">Confirmer</label>
                                <input type="password" name="password_confirmation"
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118]">
                            </div>
                        </div>

                        <button type="submit" class="px-7 py-3.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors cursor-pointer">
                            Enregistrer les modifications
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
