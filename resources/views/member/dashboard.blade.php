@extends('layouts.app')

@section('title', 'Mon espace membre | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    {{-- 1. DARK EDITORIAL MEMBER HEADER --}}
    <section class="pt-3 sm:pt-5 px-3 sm:px-5 bg-[#f5f5e9]">
        <div class="relative max-w-[1560px] mx-auto rounded-[28px] sm:rounded-[44px] bg-[#0d1118] text-white overflow-hidden px-5 sm:px-12 lg:px-16 pt-24 sm:pt-32 pb-12 sm:pb-16 shadow-2xl">
            <div class="pointer-events-none absolute -top-24 right-0 w-[500px] h-[500px] rounded-full bg-[#2563eb]/20 blur-[130px]"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-end justify-between gap-8">
                <div>
                    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 text-[#60a5fa] text-[11px] font-semibold uppercase tracking-wider">
                        Espace Membre
                    </span>
                    <h1 class="mt-4 text-3xl sm:text-5xl font-semibold tracking-[-0.035em] leading-[1.08]">
                        Bonjour, {{ $user->name }}
                    </h1>
                    <p class="mt-3 text-sm sm:text-base text-white/70 max-w-2xl">
                        Retrouvez vos formations, suivez votre progression leçon par leçon et accédez à vos dossiers Premium.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('member.profile') }}" class="px-5 py-2.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/10 text-xs font-semibold text-white transition-colors">
                        Mon profil
                    </a>
                    @if ($user->is_admin)
                        <a href="/admin" class="px-5 py-2.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-xs font-semibold text-white transition-colors">
                            Ouvrir le Back-Office
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-5 py-2.5 rounded-full bg-white/5 hover:bg-red-500/20 border border-white/10 text-xs font-semibold text-white/80 hover:text-white transition-colors cursor-pointer">
                            Déconnexion
                        </button>
                    </form>
                </div>
            </div>

            {{-- 5. RAPPEL COMMUNAUTÉ WHATSAPP & RÉSEAUX --}}
            <x-community-banner />
        </div>
    </section>

    <section class="py-14 sm:py-20 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]">
        <div class="max-w-[1440px] mx-auto flex flex-col gap-14 sm:gap-16">
            @if (session('status'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-4 text-sm text-emerald-900 font-medium">
                    {{ session('status') }}
                </div>
            @endif

            {{-- 2. MES FORMATIONS --}}
            <div>
                <div class="flex items-end justify-between gap-4 mb-6">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Apprentissage</span>
                        <h2 class="mt-1 text-2xl sm:text-3xl font-semibold text-[#0d1118] tracking-[-0.03em]">
                            Mes formations ({{ $myCourses->count() }})
                        </h2>
                    </div>
                    <a href="{{ route('courses.index') }}" class="text-xs font-semibold text-[#2563eb] hover:underline">
                        Explorer tout le catalogue →
                    </a>
                </div>

                @if ($myCourses->isEmpty())
                    <div class="rounded-[28px] bg-white border border-black/[0.06] p-8 sm:p-10 text-center">
                        <p class="text-base font-semibold text-[#0d1118]">Vous n’avez pas encore commencé de formation.</p>
                        <p class="mt-2 text-sm text-[#616161]">Commencez dès maintenant avec l’une des formations gratuites ci-dessous !</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach ($myCourses as $course)
                            @php
                                $total = (int) $course->lessons_count;
                                $done = (int) ($completedByCourse[$course->id] ?? 0);
                                $pct = $total > 0 ? (int) round(($done / $total) * 100) : 0;
                            @endphp
                            <div class="rounded-[28px] bg-[#f7f7ed] border border-black/[0.06] p-3 flex flex-col">
                                <div class="rounded-[22px] bg-white border border-black/[0.04] p-6 flex-1 flex flex-col justify-between">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 text-[11px]">
                                            <span class="px-3 py-1 rounded-full bg-[#2563eb]/10 text-[#2563eb] font-semibold">{{ $course->level }}</span>
                                            @if ($course->isFree())
                                                <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 font-semibold">Gratuit</span>
                                            @endif
                                        </div>
                                        <h3 class="mt-4 text-lg font-semibold text-[#0d1118] leading-snug">{{ $course->title }}</h3>
                                        <p class="mt-2 text-xs text-[#616161] line-clamp-2">{{ $course->subtitle }}</p>
                                    </div>

                                    <div class="mt-6 pt-5 border-t border-black/[0.06]">
                                        <div class="flex items-center justify-between text-xs mb-2">
                                            <span class="text-[#616161]">Progression</span>
                                            <span class="font-semibold text-[#0d1118]">{{ $done }}/{{ $total }} leçons · {{ $pct }}%</span>
                                        </div>
                                        <div class="h-2 rounded-full bg-[#f5f5e9] overflow-hidden">
                                            <div class="h-full rounded-full bg-[#2563eb] transition-all" style="width: {{ $pct }}%"></div>
                                        </div>

                                        <a href="{{ route('member.courses.learn', $course) }}" class="mt-5 inline-flex items-center justify-center w-full py-3 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors">
                                            {{ $done > 0 ? 'Continuer la formation →' : 'Commencer la formation →' }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- 3. FORMATIONS GRATUITES DISPONIBLES --}}
            @if ($freeCourses->isNotEmpty())
                <div>
                    <span class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700">Accès libre offert</span>
                    <h2 class="mt-1 text-2xl sm:text-3xl font-semibold text-[#0d1118] tracking-[-0.03em] mb-6">
                        Formations gratuites à débloquer en 1 clic
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach ($freeCourses as $course)
                            <div class="rounded-[28px] bg-[#0d1118] text-white p-7 sm:p-8 flex flex-col justify-between shadow-lg">
                                <div>
                                    <div class="flex items-center gap-2 text-[11px]">
                                        <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 font-semibold">100 % Gratuit</span>
                                        <span class="px-3 py-1 rounded-full bg-white/10 text-white/80">{{ $course->duration_label }}</span>
                                    </div>
                                    <h3 class="mt-4 text-xl font-semibold leading-snug">{{ $course->title }}</h3>
                                    <p class="mt-2 text-sm text-white/70">{{ $course->subtitle }}</p>
                                </div>

                                <div class="mt-6 flex flex-wrap items-center gap-3">
                                    <form method="POST" action="{{ route('member.courses.enroll-free', $course) }}">
                                        @csrf
                                        <button type="submit" class="px-6 py-3 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold transition-colors cursor-pointer">
                                            Rejoindre gratuitement →
                                        </button>
                                    </form>
                                    <a href="{{ route('courses.show', $course) }}" class="px-5 py-3 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors">
                                        Voir le programme
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- 4. MES DOSSIERS PREMIUM + MES COMMANDES --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <div class="lg:col-span-6 rounded-[30px] bg-white border border-black/[0.06] p-7">
                    <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Bibliothèque</span>
                    <h2 class="mt-1 text-xl font-semibold text-[#0d1118]">Mes dossiers Premium ({{ $myPosts->count() }})</h2>

                    @if ($myPosts->isEmpty())
                        <p class="mt-4 text-sm text-[#616161]">Aucun dossier Premium débloqué pour l’instant. <a href="{{ route('blog.index') }}" class="text-[#2563eb] font-semibold hover:underline">Parcourir le blog</a>.</p>
                    @else
                        <ul class="mt-5 divide-y divide-black/[0.06]">
                            @foreach ($myPosts as $post)
                                <li class="py-3.5 flex items-center justify-between gap-4">
                                    <div>
                                        <p class="text-sm font-semibold text-[#0d1118]">{{ $post->title }}</p>
                                        <p class="text-xs text-[#737373]">{{ $post->category }} · {{ $post->reading_time_minutes }} min</p>
                                    </div>
                                    <a href="{{ route('blog.show', $post) }}" class="px-4 py-2 rounded-full bg-[#f7f7ed] hover:bg-[#2563eb] hover:text-white text-xs font-semibold text-[#0d1118] transition-colors shrink-0">
                                        Lire
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="lg:col-span-6 rounded-[30px] bg-white border border-black/[0.06] p-7">
                    <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Historique</span>
                    <h2 class="mt-1 text-xl font-semibold text-[#0d1118]">Mes commandes ({{ $orders->count() }})</h2>

                    @if ($orders->isEmpty())
                        <p class="mt-4 text-sm text-[#616161]">Aucune commande enregistrée pour le moment.</p>
                    @else
                        <ul class="mt-5 divide-y divide-black/[0.06]">
                            @foreach ($orders as $order)
                                <li class="py-3.5 flex items-center justify-between gap-4">
                                    <div>
                                        <p class="text-sm font-semibold text-[#0d1118]">{{ $order->productTitle() }}</p>
                                        <p class="text-xs text-[#737373]">{{ $order->reference }} · {{ $order->created_at->format('d/m/Y') }}</p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="text-sm font-semibold text-[#0d1118]">{{ $order->formattedAmount() }}</p>
                                        <span class="text-[11px] font-semibold {{ $order->isPaid() ? 'text-emerald-600' : 'text-amber-600' }}">
                                            {{ $order->isPaid() ? 'Payée' : 'En attente' }}
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            {{-- 5. RAPPEL COMMUNAUTÉ WHATSAPP & RÉSEAUX --}}
            <x-community-banner />
        </div>
    </section>
@endsection
