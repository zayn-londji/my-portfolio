@extends('layouts.app')

@section('title', $course->title.' — Lecteur de formation | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <section class="pt-24 sm:pt-28 pb-16 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9] min-h-screen">
        <div class="max-w-[1480px] mx-auto">
            @if (session('status'))
                <div class="mb-6 rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-3.5 text-sm text-emerald-900 font-medium">
                    {{ session('status') }}
                </div>
            @endif

            <livewire:course-player :course="$course" />
        </div>
    </section>
@endsection
