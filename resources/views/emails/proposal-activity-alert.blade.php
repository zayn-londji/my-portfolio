<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Alerte Proposition</title>
</head>
<body style="margin:0;padding:24px 12px;background:#f5f5e9;font-family:'Plus Jakarta Sans',Arial,sans-serif;color:#0d1118;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:600px;margin:0 auto;">
        <tr>
            <td style="background:#0d1118;color:#ffffff;padding:24px 28px;border-radius:20px 20px 0 0;">
                <div style="font-size:18px;font-weight:800;letter-spacing:-0.02em;margin-bottom:8px;">
                    ZL<span style="color:#2563eb;">.</span>
                </div>
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.12em;color:#93c5fd;margin-bottom:6px;">
                    {{ $alertType === 'response_submitted' ? 'Cadrage client reçu' : 'Première ouverture détectée' }}
                </div>
                <h1 style="margin:0;font-size:21px;line-height:1.3;font-weight:700;color:#ffffff;">
                    {{ $clientLabel }}
                </h1>
                <p style="margin:6px 0 0;font-size:13px;color:rgba(255,255,255,0.75);">
                    {{ $proposal->title }}
                </p>
            </td>
        </tr>
        <tr>
            <td style="background:#ffffff;padding:24px 28px;border:1px solid #e5e5d8;border-top:none;border-radius:0 0 20px 20px;">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom:18px;background:#f5f5e9;border-radius:12px;">
                    <tr>
                        <td style="padding:12px 14px;font-size:12px;color:#334155;">
                            <strong>Appareil :</strong> {{ ucfirst((string) ($event?->device_type ?: 'inconnu')) }}
                            @if ($event?->browser) · {{ $event->browser }} @endif
                            <br>
                            <strong>Date :</strong> {{ ($event?->created_at ?? now())->format('d/m/Y à H:i') }}
                            <br>
                            <strong>Compteurs :</strong> {{ $proposal->views_count }} vue(s) · {{ $proposal->pdf_downloads_count }} PDF · {{ $proposal->whatsapp_clicks_count }} clic(s) WhatsApp
                        </td>
                    </tr>
                </table>

                @if ($alertType === 'response_submitted' && $response)
                    @if (filled($response->selected_budget_option))
                        <div style="margin-bottom:14px;padding:10px 14px;border-radius:10px;background:#eff6ff;border:1px solid #bfdbfe;font-size:13px;color:#1e3a8a;">
                            <strong>Option sélectionnée :</strong> {{ $response->selected_budget_option }}
                        </div>
                    @endif

                    @if (is_array($response->selected_bricks) && count($response->selected_bricks) > 0)
                        <div style="margin-bottom:14px;padding:10px 14px;border-radius:10px;background:#f8fafc;border:1px solid #cbd5e1;font-size:12px;color:#0f172a;">
                            <strong>Briques retenues :</strong> {{ implode(', ', $response->selected_bricks) }}
                        </div>
                    @endif

                    <h2 style="margin:0 0 10px;font-size:14px;font-weight:700;color:#0d1118;">
                        Réponses de {{ $response->respondent_name ?: $proposal->client_name }}
                    </h2>

                    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom:16px;">
                        @foreach ((array) $response->answers as $answer)
                            <tr>
                                <td style="padding:8px 0;border-bottom:1px solid #f1f5f9;font-size:12px;line-height:1.45;">
                                    <div style="font-weight:700;color:#0d1118;">{{ $answer['question'] ?? '' }}</div>
                                    <div style="color:#475569;margin-top:2px;">
                                        @if (filled($answer['status'] ?? null))
                                            <span style="display:inline-block;padding:2px 8px;border-radius:99px;background:#e2e8f0;color:#0f172a;font-weight:700;font-size:11px;margin-right:6px;">
                                                {{ \App\Models\ProposalResponse::statusLabel($answer['status']) }}
                                            </span>
                                        @endif
                                        @if (filled($answer['text'] ?? null))
                                            {{ $answer['text'] }}
                                        @elseif (filled($answer['note'] ?? null))
                                            {{ $answer['note'] }}
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </table>

                    @if (filled($response->free_comment))
                        <div style="margin-bottom:18px;padding:12px 14px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;font-size:12px;color:#334155;">
                            <strong>Commentaire libre :</strong> {{ $response->free_comment }}
                        </div>
                    @endif
                @endif

                <table role="presentation" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="padding-right:10px;">
                            <a href="{{ $adminUrl }}" style="display:inline-block;padding:12px 20px;border-radius:99px;background:#2563eb;color:#ffffff;text-decoration:none;font-size:13px;font-weight:700;">
                                Ouvrir dans l’admin
                            </a>
                        </td>
                        <td>
                            <a href="{{ $proposal->buildSendToClientWhatsappUrl() }}" style="display:inline-block;padding:12px 18px;border-radius:99px;background:#f5f5e9;color:#0d1118;text-decoration:none;font-size:13px;font-weight:700;">
                                Relancer sur WhatsApp
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
