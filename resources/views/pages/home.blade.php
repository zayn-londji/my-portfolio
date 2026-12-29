@extends('layouts.app')

@php
    $site = \App\Models\SiteSetting::allKeyed();
    $seo = app(\App\Services\SeoService::class);
    $showFaq = filter_var($site['home_show_faq'] ?? true, FILTER_VALIDATE_BOOLEAN);
@endphp

@section('title', $site['default_meta_title'] ?: 'Zayn LONDJI — Acquisition digitale, web & outils métier')
@section('meta_description', $site['default_meta_description'] ?: 'Stratégie digitale, SEO, campagnes Google Ads & Meta Ads, sites web professionnels, ERP/CRM sur mesure et automatisations IA pour entreprises.')
@section('canonical_url', $seo->baseUrl().'/')

@if ($showFaq)
    @push('json_ld')
        <script type="application/ld+json">{!! json_encode($seo->homeFaqJsonLd(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endpush
@endif

@section('content')
    @include('pages.home-sections.hero', ['site' => $site])
    @if (filter_var($site['home_show_comparison'] ?? true, FILTER_VALIDATE_BOOLEAN))
        @include('pages.home-sections.comparison')
    @endif
    @include('pages.home-sections.services', ['site' => $site])
    @include('pages.home-sections.how-we-work')
    @include('pages.home-sections.formations-and-proof', ['site' => $site])
    @include('pages.home-sections.case-study-and-pricing', ['site' => $site])
    @include('pages.home-sections.faq-insights-cta', ['site' => $site])
@endsection
