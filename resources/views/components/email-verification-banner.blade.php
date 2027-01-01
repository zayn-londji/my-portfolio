@if (auth()->check() && ! auth()->user()->is_admin && ! auth()->user()->hasVerifiedEmail())
    <div class="rounded-[24px] bg-amber-50 border border-amber-200/90 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-amber-800">
                <span class="size-2 rounded-full bg-amber-500"></span>
                Email non confirmé
            </div>
            <p class="text-sm font-semibold text-[#0d1118]">
                Confirmez <span class="text-[#2563eb]">{{ auth()->user()->email }}</span> pour débloquer toutes vos actions.
            </p>
            <p class="text-xs text-amber-900/80 max-w-2xl">
                L’inscription aux formations gratuites, le téléchargement des supports, les commandes connectées, le changement de mot de passe et le Studio CV nécessitent une adresse confirmée.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors cursor-pointer">
                    Renvoyer l’email
                </button>
            </form>
            <a href="{{ route('member.profile') }}" class="px-4 py-2.5 rounded-full bg-white hover:bg-[#f7f7ed] border border-amber-300/80 text-xs font-semibold text-[#0d1118] transition-colors">
                Lier Google
            </a>
        </div>
    </div>
@endif
