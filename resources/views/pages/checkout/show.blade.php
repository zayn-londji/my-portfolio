@extends('layouts.app')

@section('title', 'Finaliser votre commande — '.$product->title.' | Zayn LONDJI')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <section class="pt-28 sm:pt-36 pb-20 px-3 sm:px-6 lg:px-8 bg-[#f5f5e9]">
        <div class="max-w-[1160px] mx-auto">
            <a href="{{ $type === 'course' ? route('courses.show', $product) : route('blog.show', $product) }}"
               class="group inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-black/[0.06] text-xs font-semibold text-[#525252] hover:text-[#2563eb] transition-colors">
                <x-icon-arrow direction="left" class="size-3.5" />
                <span>Retour {{ $type === 'course' ? 'à la formation' : 'à l’article' }}</span>
            </a>

            @if (session('status'))
                <div class="mt-6 rounded-2xl bg-blue-50 border border-blue-200 px-5 py-4 text-sm text-blue-900">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->has('payment'))
                <div class="mt-6 rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-sm text-rose-800">
                    {{ $errors->first('payment') }}
                </div>
            @endif

            <div class="mt-6 rounded-[30px] sm:rounded-[40px] bg-[#f7f7ed] border border-black/[0.06] p-3 sm:p-5 shadow-md grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                {{-- Left Dark Order Summary (5 cols) --}}
                <div class="lg:col-span-5 rounded-[24px] sm:rounded-[30px] bg-[#1c1c1c] text-white p-7 sm:p-10 flex flex-col justify-between">
                    <div>
                        <span class="inline-block px-3 py-1 rounded-full bg-[#2563eb] text-white text-[11px] font-semibold uppercase tracking-wider">
                            {{ $type === 'course' ? 'Formation Vidéo' : 'Dossier Premium' }}
                        </span>

                        <h1 class="mt-5 text-2xl sm:text-3xl font-semibold tracking-[-0.025em] leading-snug">
                            {{ $product->title }}
                        </h1>

                        <p class="mt-3 text-xs sm:text-sm text-white/70 leading-relaxed">
                            {{ $type === 'course' ? $product->subtitle : $product->excerpt }}
                        </p>

                        <ul class="mt-7 pt-6 border-t border-white/10 space-y-3 text-xs sm:text-sm text-white/85">
                            <li class="flex items-center gap-2.5">
                                <span class="size-5 rounded-full bg-[#2563eb]/25 text-[#60a5fa] flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>Déblocage instantané après validation</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="size-5 rounded-full bg-[#2563eb]/25 text-[#60a5fa] flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>Accès permanent dans votre espace membre</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="size-5 rounded-full bg-[#2563eb]/25 text-[#60a5fa] flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>Paiement sécurisé par PayPal ou Carte bancaire</span>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-10 pt-6 border-t border-white/10">
                        <p class="text-[11px] uppercase tracking-[0.16em] text-white/50 font-semibold">Total à régler</p>
                        <p class="mt-1.5 text-4xl font-semibold tracking-tight text-white">
                            {{ $product->formattedPrice() }}
                        </p>
                        @if ($xafAmount > 0)
                            <p class="mt-1 text-xs text-white/55">ou {{ number_format($xafAmount, 0, ',', ' ') }} FCFA via Orange Money / MTN MoMo</p>
                        @endif
                    </div>
                </div>

                {{-- Right Checkout Payment Card (7 cols) --}}
                <div class="lg:col-span-7 rounded-[24px] sm:rounded-[30px] bg-white border border-black/[0.04] p-6 sm:p-10">
                    <h2 class="text-xl sm:text-2xl font-semibold text-[#242424] tracking-[-0.025em]">
                        Finaliser votre accès
                    </h2>
                    <p class="mt-1 text-xs sm:text-sm text-[#616161]">
                        Votre accès sera associé à l’adresse email ci-dessous.
                    </p>

                    <form method="POST" action="{{ route('checkout.paypal.create') }}" class="mt-7 space-y-5">
                        @csrf
                        <input type="hidden" name="type" value="{{ $type }}">
                        <input type="hidden" name="slug" value="{{ $product->slug }}">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-2">Nom complet *</label>
                                <input type="text" name="customer_name" required
                                       value="{{ old('customer_name', auth()->user()?->name) }}"
                                       placeholder="Votre nom complet"
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/10 px-4 py-3 text-sm text-[#242424] focus:outline-none focus:border-[#2563eb]">
                                @error('customer_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#242424] mb-2">Email de réception d’accès *</label>
                                <input type="email" name="customer_email" required
                                       value="{{ old('customer_email', auth()->user()?->email) }}"
                                       placeholder="vous@exemple.com"
                                       class="w-full rounded-2xl bg-[#f7f7ed] border border-black/10 px-4 py-3 text-sm text-[#242424] focus:outline-none focus:border-[#2563eb]">
                                @error('customer_email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        {{-- Method 1: PayPal Business / Cards --}}
                        <div class="pt-3 space-y-3">
                            <p class="text-xs font-semibold text-[#242424]">Moyen de paiement</p>

                            <div class="rounded-2xl border-2 border-[#2563eb] bg-[#2563eb]/[0.04] p-5">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-[#242424]">PayPal Business &amp; Carte Bancaire (EUR)</p>
                                        <p class="text-xs text-[#616161] mt-0.5">Visa, Mastercard ou solde PayPal — validation immédiate.</p>
                                    </div>
                                    <span class="px-3 py-1 rounded-full bg-[#2563eb] text-white text-[10px] font-bold uppercase">Actif</span>
                                </div>

                                @if (! $paypalConfigured)
                                    <div class="mt-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900">
                                        Configuration requise : ajoutez <code class="font-mono font-semibold">PAYPAL_CLIENT_ID</code> et <code class="font-mono font-semibold">PAYPAL_CLIENT_SECRET</code> dans votre fichier <code class="font-mono">.env</code>.
                                    </div>
                                @endif

                                <button type="submit"
                                        class="group mt-5 inline-flex items-center justify-center gap-2.5 w-full min-h-[48px] px-6 py-3.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-sm font-semibold shadow-lg transition-colors cursor-pointer">
                                    <span>Payer {{ $product->formattedPrice() }} avec PayPal / Carte</span>
                                    <x-icon-arrow direction="up-right" class="size-3.5" />
                                </button>
                            </div>

                            {{-- Method 2: Orange Money & MTN MoMo via Fapshi --}}
                            @if ($xafAmount >= 100)
                                <div class="rounded-2xl border border-black/[0.1] bg-[#f7f7ed] p-5">
                                    <div class="flex items-center justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-[#242424]">Orange Money &amp; MTN MoMo (FCFA · Fapshi)</p>
                                            <p class="text-xs text-[#616161] mt-0.5">Paiement mobile instantané au Cameroun — 0 frais cachés.</p>
                                        </div>
                                        <span class="px-3 py-1 rounded-full {{ $fapshiConfigured ? 'bg-emerald-600 text-white' : 'bg-amber-200 text-amber-900' }} text-[10px] font-bold uppercase">
                                            {{ $fapshiConfigured ? 'Actif' : 'En attente clés' }}
                                        </span>
                                    </div>

                                    @if (! $fapshiConfigured)
                                        <div class="mt-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900">
                                            Prêt à activer dès validation Fapshi : ajoutez <code class="font-mono font-semibold">FAPSHI_API_USER</code> et <code class="font-mono font-semibold">FAPSHI_API_KEY</code> dans <code class="font-mono">.env</code>.
                                        </div>
                                    @endif

                                    <button type="submit"
                                            formaction="{{ route('checkout.fapshi.create') }}"
                                            class="group mt-5 inline-flex items-center justify-center gap-2.5 w-full min-h-[48px] px-6 py-3.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-sm font-semibold shadow-md transition-colors cursor-pointer">
                                        <span>Payer {{ number_format($xafAmount, 0, ',', ' ') }} FCFA par Orange / MTN MoMo</span>
                                        <x-icon-arrow direction="up-right" class="size-3.5" />
                                    </button>
                                </div>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
