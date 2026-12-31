@extends('layouts.proposal')

@section('title', 'Proposition privée — Code d’accès requis | Zayn LONDJI')
@section('meta_description', 'Ce document stratégique privé est protégé par un code d’accès.')

@section('content')
    <section class="min-h-[75vh] pt-28 pb-16 px-4 flex items-center justify-center">
        <div class="w-full max-w-[440px] rounded-[30px] bg-[#0d1118] text-white p-7 sm:p-9 shadow-[0_24px_60px_rgba(13,17,24,0.20)]">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-[11px] font-semibold text-white/85">
                <span class="size-1.5 rounded-full bg-[#60a5fa]"></span>
                <span>Accès protégé</span>
            </span>

            <h1 class="mt-4 text-2xl font-semibold tracking-[-0.025em] text-white">
                Proposition confidentielle
            </h1>
            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-white/70">
                Saisissez le code d’accès qui vous a été transmis sur WhatsApp pour consulter cette présentation.
            </p>

            <form method="POST" action="{{ route('proposals.unlock', ['slug' => $proposal->slug]) }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="access_code" class="sr-only">Code d’accès</label>
                    <input
                        id="access_code"
                        name="access_code"
                        type="text"
                        required
                        autocomplete="one-time-code"
                        placeholder="Code d’accès"
                        class="w-full min-h-[48px] rounded-2xl bg-white/10 border border-white/15 px-4 text-sm text-white placeholder:text-white/40 focus:outline-none focus:border-[#60a5fa] focus:bg-white/15"
                    >
                    @error('access_code')
                        <p class="mt-2 text-xs font-medium text-rose-300">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="group w-full inline-flex items-center justify-center gap-2 min-h-[48px] rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-sm font-semibold shadow-lg transition-colors cursor-pointer"
                >
                    <span>Ouvrir la proposition</span>
                    <x-icon-arrow direction="right" class="size-4" />
                </button>
            </form>
        </div>
    </section>
@endsection
