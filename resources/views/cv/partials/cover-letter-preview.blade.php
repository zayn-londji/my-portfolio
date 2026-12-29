@php
    $primary = $design['primary_color'] ?? '#0d1118';
    $accent = $design['accent_color'] ?? '#2563eb';
    $textColor = $design['text_color'] ?? '#1f2937';
    $mutedColor = $design['muted_color'] ?? '#5b6472';
    $paragraphs = array_values(array_filter(
        preg_split('/\r?\n\s*\r?\n/', trim((string) ($letterData['body'] ?? ''))) ?: [],
        fn (string $p): bool => trim($p) !== ''
    ));
    $contactParts = array_filter([
        $basics['email'] ?? '',
        $basics['phone'] ?? '',
        $basics['location'] ?? '',
        $schema->shortDisplayUrl($basics['website'] ?? ''),
    ]);
@endphp

<div class="cv-sheet" style="border-top: 5px solid {{ $accent }}; padding: 0;">
    <div style="padding: {{ (int) ($design['margin_top_mm'] ?? 16) }}mm {{ (int) ($design['margin_mm'] ?? 16) }}mm {{ (int) ($design['margin_bottom_mm'] ?? 14) }}mm {{ (int) ($design['margin_mm'] ?? 16) }}mm;">
        {{-- Matching Sender Header --}}
        <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:18px; padding-bottom:14px; border-bottom:1px solid rgba(15,23,42,0.14);">
            <div>
                <h1 style="font-family: var(--cv-font-heading); font-size: 1.9em; font-weight: 800; color: {{ $primary }}; letter-spacing: -0.025em;">
                    {{ $basics['full_name'] ?: 'Votre Nom' }}
                </h1>
                @if (filled($basics['headline'] ?? ''))
                    <div style="font-size: 0.98em; font-weight: 600; color: {{ $accent }}; margin-top: 3px;">{{ $basics['headline'] }}</div>
                @endif
            </div>
            <div style="text-align:right; font-size:0.8em; color: {{ $mutedColor }}; line-height:1.5;">
                @foreach ($contactParts as $cp)
                    <div>{{ $cp }}</div>
                @endforeach
            </div>
        </div>

        {{-- Date & Recipient --}}
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:24px; margin-top:26px;">
            <div style="font-size:0.88em; color: {{ $mutedColor }};">
                {{ $letterData['location_date'] ?? '' }}
            </div>
            <div style="min-width:42%; border-left:2px solid rgba(15,23,42,0.14); padding-left:12px; font-size:0.9em; line-height:1.5; color: {{ $textColor }};">
                @if (filled($letterData['recipient_company'] ?? ''))
                    <div style="font-weight:700; color:{{ $primary }};">{{ $letterData['recipient_company'] }}</div>
                @endif
                @if (filled($letterData['recipient_name'] ?? ''))
                    <div>{{ $letterData['recipient_name'] }}</div>
                @endif
                @if (filled($letterData['recipient_role'] ?? ''))
                    <div style="color:{{ $mutedColor }};">{{ $letterData['recipient_role'] }}</div>
                @endif
                @if (filled($letterData['recipient_address'] ?? ''))
                    <div style="color:{{ $mutedColor }};">{!! nl2br(e($letterData['recipient_address'])) !!}</div>
                @endif
            </div>
        </div>

        {{-- Subject --}}
        @if (filled($letterData['subject'] ?? ''))
            <div style="margin-top:28px; padding:9px 13px; background:#f8fafc; border-left:3px solid {{ $accent }}; font-size:0.96em; font-weight:700; color:{{ $primary }};">
                Objet : {{ $letterData['subject'] }}
            </div>
        @endif

        {{-- Body --}}
        <div style="margin-top:24px; font-size:0.95em; line-height:1.68; color:{{ $textColor }};">
            @if (filled($letterData['salutation'] ?? ''))
                <p style="margin-bottom:14px; color:{{ $primary }};">{{ $letterData['salutation'] }}</p>
            @endif

            @foreach ($paragraphs as $p)
                <p style="margin-bottom:14px; text-align:justify;">{!! $schema->formatRichText($p) !!}</p>
            @endforeach

            @if (filled($letterData['closing'] ?? ''))
                <p style="margin-top:20px;">{{ $letterData['closing'] }}</p>
            @endif
        </div>

        <div style="margin-top:34px;">
            <div style="font-family: var(--cv-font-heading); font-size:1.12em; font-weight:800; color:{{ $primary }};">
                {{ ($letterData['signature_name'] ?? '') ?: ($basics['full_name'] ?? '') }}
            </div>
            @if (filled($basics['headline'] ?? ''))
                <div style="font-size:0.82em; color:{{ $accent }}; margin-top:2px;">{{ $basics['headline'] }}</div>
            @endif
        </div>
    </div>
</div>
