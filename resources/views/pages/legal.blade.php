@extends('layouts.app')

@section('title', $title.' · Zayn LONDJI')
@section('meta_description', $title.' de Zayn LONDJI.')
@if ($legalPagesNoindex)
    @section('meta_robots', 'noindex,follow')
@endif

@section('content')
    <main class="px-3 sm:px-5 pt-28 sm:pt-36 pb-16 sm:pb-24">
        <article class="max-w-4xl mx-auto rounded-[28px] sm:rounded-[40px] bg-white px-6 py-10 sm:px-12 sm:py-14 shadow-sm border border-black/[0.04]">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb] mb-4">Informations légales</p>
            <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-[#0d1118]">{{ $title }}</h1>
            <div class="legal-prose mt-8 sm:mt-12 text-sm sm:text-base leading-7 text-[#424242]">
                {!! \Illuminate\Support\Str::markdown($content, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
            </div>
            @if ($page === 'cookies')
                <button type="button" data-open-cookie-settings class="mt-8 rounded-full bg-[#0d1118] px-5 py-3 text-sm font-semibold text-white hover:bg-[#1c1c1c]">Gérer mes cookies</button>
            @endif
        </article>
    </main>
@endsection
