<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Lien expiré ou indisponible — zaynlondji.com</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f5f5e9;
            color: #0d1118;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border: 1px solid rgba(13, 17, 24, 0.08);
            border-radius: 20px;
            padding: 36px 32px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(13, 17, 24, 0.08);
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 9999px;
            background: #fef2f2;
            color: #b91c1c;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 18px;
        }
        h1 { margin: 0 0 10px; font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }
        p { margin: 0 0 24px; font-size: 14px; line-height: 1.6; color: #52525b; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 18px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }
        .btn-primary { background: #2563eb; color: #ffffff; }
        .btn-ghost { background: #f5f5e9; color: #0d1118; border: 1px solid rgba(13, 17, 24, 0.12); }
    </style>
</head>
<body>
    <main class="card">
        <div class="badge">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Lien {{ isset($shareLink) && ! $shareLink->is_active ? 'révoqué' : 'expiré' }}
        </div>
        <h1>Ce lien de partage n’est plus actif</h1>
        <p>
            Pour des raisons de confidentialité, l’accès à ce CV a expiré ou été désactivé.
            N’hésitez pas à demander un lien à jour ou à découvrir le portfolio complet.
        </p>
        <div class="actions">
            <a href="{{ route('contact') }}" class="btn btn-primary">
                <span>Demander un nouveau lien</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
            </a>
            <a href="{{ route('home') }}" class="btn btn-ghost">Visiter zaynlondji.com</a>
        </div>
    </main>
</body>
</html>
