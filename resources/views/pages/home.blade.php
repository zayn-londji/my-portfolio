@extends('layouts.app')

@section('title', 'Zayn LONDJI — Stratégie digitale, systèmes & IA')

@section('content')
    @include('pages.home-sections.hero')
    @include('pages.home-sections.comparison')
    @include('pages.home-sections.services')
    @include('pages.home-sections.how-we-work')
    @include('pages.home-sections.formations-and-proof')
    @include('pages.home-sections.case-study-and-pricing')
    @include('pages.home-sections.faq-insights-cta')
@endsection
