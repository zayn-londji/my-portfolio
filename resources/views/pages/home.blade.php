@extends('layouts.app')

@php
    $site = \App\Models\SiteSetting::allKeyed();
@endphp

@section('title', $site['default_meta_title'] ?: 'Zayn LONDJI — Acquisition digitale, sites web & outils métier')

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
