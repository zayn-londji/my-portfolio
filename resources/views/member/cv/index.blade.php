@extends('layouts.app')

@section('title', 'Mon Studio CV | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1560px] mx-auto rounded-[28px] sm:rounded-[44px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-32 pb-12 sm:pb-16 shadow-2xl">
            <div class="pointer-events-none absolute -top-24 right-0 w-[460px] h-[460px] rounded-full bg-[#2563eb]/20 blur-[130px]"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-end justify-between gap-8">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('member.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-white/80 text-[11px] font-semibold transition-colors">
                            <x-icon-arrow direction="left" class="size-3" />
                            <span>Mon espace</span>
                        </a>
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#2563eb]/25 text-[#93c5fd] text-[11px] font-semibold uppercase tracking-wider">
                            Studio CV Privé
                        </span>
                    </div>
                    <h1 class="mt-4 text-3xl sm:text-5xl font-semibold tracking-[-0.035em] leading-[1.08]">
                        Vos CV, sur mesure.
                    </h1>
                    <p class="mt-3 text-sm sm:text-base text-white/70 max-w-2xl">
                        Concevez un CV Maître puis dupliquez-le en variantes ciblées. 9 templates calibrés, aperçu A4/Letter en direct et exports PDF, JSON &amp; Texte ATS.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="px-4 py-2.5 rounded-full bg-white/10 border border-white/10 text-xs text-white/85 font-medium">
                        @if ($remainingSlots === null)
                            Quota : <strong class="text-white">Illimité</strong> ({{ $resumes->count() }} créé{{ $resumes->count() > 1 ? 's' : '' }})
                        @else
                            Quota : <strong class="text-white">{{ $resumes->count() }}/{{ $user->cv_studio_max_resumes }}</strong> CV
                        @endif
                    </div>
                    @if ($user->is_admin)
                        <a href="/admin/resumes" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition-colors">
                            <span>Vue Back-Office</span>
                            <x-icon-arrow direction="up-right" class="size-3.5" />
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="py-12 sm:py-16 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]" x-data="{ showCreate: false, selectedTemplate: 'timeline-ribbon', showImport: false }">
        <div class="max-w-[1440px] mx-auto flex flex-col gap-12">
            @if (session('status'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-4 text-sm text-emerald-900 font-medium">
                    {{ session('status') }}
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-sm text-rose-900 font-medium">
                    {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-sm text-rose-900">
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- Barre d'actions principales --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-semibold text-[#0d1118] tracking-[-0.03em]">
                        Mes CV ({{ $resumes->count() }})
                    </h2>
                    <p class="mt-1 text-xs text-[#616161]">
                        Moteur d’export actif :
                        <strong class="text-[#0d1118]">
                            @if ($activePdfDriver === 'mpdf')
                                mPDF natif PHP (1-clic serveur, prêt pour Coolify)
                            @elseif ($activePdfDriver === 'gotenberg')
                                Gotenberg PDF serveur (haute fidélité)
                            @elseif ($activePdfDriver === 'chromium')
                                Chromium headless local (vectoriel)
                            @else
                                Impression A4/Letter calibrée navigateur
                            @endif
                        </strong>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($canCreate)
                        <button type="button" @click="showImport = !showImport; showCreate = false" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white hover:bg-[#f7f7ed] border border-black/10 text-xs font-semibold text-[#0d1118] transition-colors cursor-pointer">
                            Importer un JSON
                        </button>
                        <button type="button" @click="showCreate = !showCreate; showImport = false" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-xs font-semibold text-white transition-colors cursor-pointer">
                            Nouveau CV
                        </button>
                    @else
                        <span class="px-4 py-2 rounded-full bg-amber-100 text-amber-900 text-xs font-semibold">
                            Quota atteint — supprimez un CV pour en créer un nouveau.
                        </span>
                    @endif
                </div>
            </div>

            {{-- Formulaire création rapide --}}
            @if ($canCreate)
                <form x-show="showCreate" x-cloak x-transition method="POST" action="{{ route('cv.store') }}" class="rounded-[28px] bg-white border border-black/[0.08] p-6 sm:p-8 shadow-sm">
                    @csrf
                    <div class="flex items-center justify-between gap-4 mb-5">
                        <h3 class="text-lg font-semibold text-[#0d1118]">Créer un nouveau CV</h3>
                        <button type="button" @click="showCreate = false" class="text-xs text-[#616161] hover:text-[#0d1118] cursor-pointer">Fermer</button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div class="md:col-span-5">
                            <label class="block text-xs font-semibold text-[#0d1118] mb-1.5">Titre interne</label>
                            <input type="text" name="title" required placeholder="Ex. CV Directeur Marketing FR" class="w-full rounded-xl border border-black/15 px-4 py-2.5 text-sm focus:outline-none focus:border-[#2563eb]">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-xs font-semibold text-[#0d1118] mb-1.5">Template de départ</label>
                            <select name="template" x-model="selectedTemplate" class="w-full rounded-xl border border-black/15 px-4 py-2.5 text-sm focus:outline-none focus:border-[#2563eb]">
                                @foreach ($templates as $key => $tpl)
                                    <option value="{{ $key }}">{{ $tpl['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-[#0d1118] mb-1.5">Langue du CV</label>
                            <select name="locale" class="w-full rounded-xl border border-black/15 px-4 py-2.5 text-sm focus:outline-none focus:border-[#2563eb]">
                                @foreach ($locales as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-4">
                        <label class="inline-flex items-center gap-2 text-xs text-[#4b5563] cursor-pointer">
                            <input type="checkbox" name="is_master" value="1" class="rounded border-black/20 text-[#2563eb]">
                            <span>Définir comme CV Maître (référence à dupliquer)</span>
                        </label>
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors cursor-pointer">
                            <span>Créer et ouvrir le Studio</span>
                            <x-icon-arrow direction="right" class="size-3.5" />
                        </button>
                    </div>
                </form>

                {{-- Formulaire import JSON --}}
                <form x-show="showImport" x-cloak x-transition method="POST" action="{{ route('cv.import') }}" enctype="multipart/form-data" class="rounded-[28px] bg-white border border-black/[0.08] p-6 sm:p-8 shadow-sm">
                    @csrf
                    <div class="flex items-center justify-between gap-4 mb-4">
                        <h3 class="text-lg font-semibold text-[#0d1118]">Importer un CV JSON (zayn-cv/v1 ou JSON Resume)</h3>
                        <button type="button" @click="showImport = false" class="text-xs text-[#616161] hover:text-[#0d1118] cursor-pointer">Fermer</button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-[#0d1118] mb-1.5">Fichier .json (max 2 Mo)</label>
                            <input type="file" name="json_file" accept=".json,.txt,application/json" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs bg-[#f7f7ed]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#0d1118] mb-1.5">Ou coller directement le JSON</label>
                            <textarea name="json_text" rows="3" placeholder='{"schema":"zayn-cv/v1", ...}' class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs font-mono focus:outline-none focus:border-[#2563eb]"></textarea>
                        </div>
                    </div>
                    <div class="mt-4 flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors cursor-pointer">
                            <span>Importer et ouvrir</span>
                            <x-icon-arrow direction="right" class="size-3.5" />
                        </button>
                    </div>
                </form>
            @endif

            {{-- Liste des CV existants --}}
            @if ($resumes->isEmpty())
                <div class="rounded-[32px] bg-white border border-black/[0.06] p-10 text-center">
                    <p class="text-lg font-semibold text-[#0d1118]">Vous n’avez pas encore créé de CV.</p>
                    <p class="mt-2 text-sm text-[#616161] max-w-md mx-auto">Choisissez un template ci-dessous pour démarrer directement dans l’éditeur split-screen temps réel.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($resumes as $resume)
                        @php
                            $meta = $templates[$resume->template] ?? $templates['executive'];
                            $colors = $meta['preview_colors'] ?? ['#0d1118', '#2563eb', '#f5f5e9'];
                        @endphp
                        <div class="rounded-[28px] bg-[#f7f7ed] border border-black/[0.06] p-3 flex flex-col">
                            <div class="rounded-[22px] bg-white border border-black/[0.04] p-6 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-4">
                                        <div class="flex items-center gap-1.5">
                                            @foreach ($colors as $c)
                                                <span class="size-3 rounded-full border border-black/10" style="background: {{ $c }}"></span>
                                            @endforeach
                                        </div>
                                        <div class="flex items-center gap-1.5 text-[10px] font-semibold">
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5e9] text-[#0d1118]">{{ strtoupper($resume->locale) }}</span>
                                            @if ($resume->is_master)
                                                <span class="px-2.5 py-0.5 rounded-full bg-[#2563eb]/10 text-[#2563eb]">Maître</span>
                                            @endif
                                        </div>
                                    </div>
                                    <h3 class="text-lg font-semibold text-[#0d1118] leading-snug">{{ $resume->title }}</h3>
                                    <p class="mt-1 text-xs text-[#616161]">{{ $meta['name'] }}</p>
                                    <p class="mt-3 text-[11px] text-[#9c9c9c]">Modifié {{ $resume->updated_at->diffForHumans() }}</p>
                                </div>

                                <div class="mt-6 pt-5 border-t border-black/[0.06] flex flex-col gap-2">
                                    <a href="{{ route('cv.studio', $resume) }}" class="inline-flex items-center justify-center gap-2 w-full py-2.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors">
                                        <span>Ouvrir dans le Studio</span>
                                        <x-icon-arrow direction="up-right" class="size-3.5" />
                                    </a>
                                    <div class="flex flex-wrap items-center justify-between gap-1.5 pt-1 text-[11px] font-semibold">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('cv.export.pdf', $resume) }}" class="px-3 py-1.5 rounded-full bg-[#f7f7ed] hover:bg-[#2563eb] hover:text-white text-[#0d1118] transition-colors">PDF</a>
                                            <a href="{{ route('cv.export.docx', $resume) }}" class="px-3 py-1.5 rounded-full bg-[#f7f7ed] hover:bg-[#0d1118] hover:text-white text-[#0d1118] transition-colors">DOCX</a>
                                            <a href="{{ route('cv.export.json', $resume) }}" class="px-3 py-1.5 rounded-full bg-[#f7f7ed] hover:bg-[#0d1118] hover:text-white text-[#0d1118] transition-colors">JSON</a>
                                            <a href="{{ route('cv.export.txt', $resume) }}" class="px-3 py-1.5 rounded-full bg-[#f7f7ed] hover:bg-[#0d1118] hover:text-white text-[#0d1118] transition-colors">ATS</a>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            @if ($canCreate)
                                                <form method="POST" action="{{ route('cv.duplicate', $resume) }}">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1.5 rounded-full text-[#4b5563] hover:text-[#2563eb] cursor-pointer">Dupliquer</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('cv.destroy', $resume) }}" onsubmit="return confirm('Supprimer ce CV ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1.5 rounded-full text-rose-600 hover:bg-rose-50 cursor-pointer">Supprimer</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Galerie rapide des 9 templates --}}
            <div class="pt-4">
                <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Modèles inclus</span>
                <h2 class="mt-1 text-2xl font-semibold text-[#0d1118] tracking-[-0.03em] mb-6">
                    9 templates professionnels, interchangeables à tout moment
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($templates as $key => $tpl)
                        <div class="rounded-2xl bg-white border border-black/[0.06] p-5 flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-1.5 mb-3">
                                    @foreach ($tpl['preview_colors'] as $c)
                                        <span class="h-2.5 flex-1 rounded-full" style="background: {{ $c }}"></span>
                                    @endforeach
                                </div>
                                <h3 class="text-sm font-semibold text-[#0d1118]">{{ $tpl['name'] }}</h3>
                                <p class="mt-1 text-xs text-[#616161] leading-relaxed">{{ $tpl['tagline'] }}</p>
                            </div>
                            @if ($canCreate)
                                <button type="button" @click="selectedTemplate = '{{ $key }}'; showCreate = true; window.scrollTo({ top: 320, behavior: 'smooth' });" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563eb] hover:underline cursor-pointer">
                                    <span>Démarrer avec ce modèle</span>
                                    <x-icon-arrow direction="right" class="size-3" />
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection
