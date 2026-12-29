<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>CV protégé | Zayn LONDJI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#0d1118] text-white flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md rounded-[28px] bg-white/[0.05] border border-white/10 p-8 sm:p-10 shadow-2xl">
        <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#2563eb]/20 text-[#93c5fd] text-[11px] font-semibold uppercase tracking-wider">
            Lien privé sécurisé
        </span>
        <h1 class="mt-4 text-2xl font-semibold tracking-[-0.025em]">Ce CV est protégé</h1>
        <p class="mt-2 text-sm text-white/65">Saisissez le mot de passe qui vous a été transmis pour consulter le document.</p>

        <form method="POST" action="{{ route('cv.share.unlock', ['token' => $token]) }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-white/80 mb-1.5">Mot de passe</label>
                <input
                    type="password"
                    name="password"
                    required
                    autofocus
                    class="w-full rounded-xl bg-white/[0.08] border border-white/15 focus:border-[#2563eb] px-4 py-3 text-sm text-white placeholder-white/40 focus:outline-none"
                    placeholder="Mot de passe d’accès"
                >
                @error('password')
                    <p class="mt-1.5 text-xs text-rose-400 font-medium">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="w-full py-3 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold transition-colors cursor-pointer">
                Accéder au CV
            </button>
        </form>
    </div>
</body>
</html>
