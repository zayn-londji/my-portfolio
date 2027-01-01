<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Alerte Sécurité Admin</title>
</head>
<body style="margin:0;padding:24px 12px;background:#f5f5e9;font-family:'Plus Jakarta Sans',Arial,sans-serif;color:#0d1118;">
    @php
        $isFailed = $alertType === 'failed_attempts';
        $badgeColor = $isFailed ? '#ef4444' : '#60a5fa';
        $badgeLabel = $isFailed
            ? $failedAttempts.' tentatives échouées détectées'
            : 'Nouvelle connexion administrateur';
    @endphp
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:600px;margin:0 auto;">
        <tr>
            <td style="background:#0d1118;color:#ffffff;padding:24px 28px;border-radius:20px 20px 0 0;">
                <div style="font-size:18px;font-weight:800;letter-spacing:-0.02em;margin-bottom:8px;">
                    ZL<span style="color:#2563eb;">.</span>
                </div>
                <div style="display:inline-block;padding:4px 10px;border-radius:99px;background:{{ $isFailed ? 'rgba(239,68,68,0.18)' : 'rgba(96,165,250,0.18)' }};font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:{{ $badgeColor }};margin-bottom:10px;">
                    {{ $badgeLabel }}
                </div>
                <h1 style="margin:0;font-size:21px;line-height:1.3;font-weight:700;color:#ffffff;">
                    {{ $admin->name }}
                </h1>
                <p style="margin:6px 0 0;font-size:13px;color:rgba(255,255,255,0.75);">
                    {{ $admin->email }}
                </p>
            </td>
        </tr>
        <tr>
            <td style="background:#ffffff;padding:24px 28px;border:1px solid #e5e5d8;border-top:none;border-radius:0 0 20px 20px;">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom:18px;background:#f5f5e9;border-radius:12px;">
                    <tr>
                        <td style="padding:14px 16px;font-size:13px;line-height:1.65;color:#1e293b;">
                            <strong>Compte :</strong> {{ $admin->name }} ({{ $admin->email }})<br>
                            <strong>Adresse IP :</strong> {{ $ipAddress }}<br>
                            <strong>Appareil &amp; navigateur :</strong> {{ $deviceSummary }}<br>
                            <strong>Date &amp; heure :</strong> {{ $occurredAt }}<br>
                            <strong>Chemin :</strong> {{ $requestPath }}
                        </td>
                    </tr>
                </table>

                @if ($isFailed)
                    <div style="margin-bottom:16px;padding:12px 14px;border-radius:12px;background:#fef2f2;border:1px solid #fecaca;font-size:13px;line-height:1.55;color:#991b1b;">
                        <strong>Vigilance recommandée :</strong> plusieurs tentatives de connexion infructueuses ont ciblé ce compte administrateur au cours des 15 dernières minutes. Si ce n’était pas vous, vérifiez la solidité de votre mot de passe et activez la double authentification (2FA).
                    </div>
                @else
                    <div style="margin-bottom:16px;padding:12px 14px;border-radius:12px;background:#eff6ff;border:1px solid #bfdbfe;font-size:13px;line-height:1.55;color:#1e3a8a;">
                        <strong>Si c’était vous :</strong> aucune action n’est nécessaire.<br>
                        <strong>Si vous ne reconnaissez pas cette connexion :</strong> changez immédiatement votre mot de passe administrateur, vérifiez vos sessions actives et activez la double authentification (2FA).
                    </div>
                @endif

                <p style="margin:0;font-size:11px;color:#64748b;">
                    Cet e-mail de sécurité a été envoyé automatiquement par zaynlondji.com.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
