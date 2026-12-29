<style>
    @page {
        size: {{ ($design['page_format'] ?? 'A4') === 'letter' ? '8.5in 11in' : '210mm 297mm' }};
        margin: 0;
    }

    .cv-sheet {
        --cv-primary: {{ $design['primary_color'] ?? '#0d1118' }};
        --cv-accent: {{ $design['accent_color'] ?? '#2563eb' }};
        --cv-text: {{ $design['text_color'] ?? '#1f2937' }};
        --cv-muted: {{ $design['muted_color'] ?? '#5b6472' }};
        --cv-sidebar-bg: {{ $design['sidebar_bg'] ?? '#f5f5e9' }};
        --cv-font-heading: {!! ($fontPairing['heading'] ?? "'Plus Jakarta Sans', ui-sans-serif, sans-serif") !!};
        --cv-font-body: {!! ($fontPairing['body'] ?? "'Plus Jakarta Sans', ui-sans-serif, sans-serif") !!};
        --cv-scale: {{ ((int) ($design['font_size_scale'] ?? 100)) / 100 }};
        --cv-lh: {{ (float) ($design['line_height'] ?? 1.48) }};
        --cv-summary-lh: {{ (float) ($design['summary_line_height'] ?? 1.62) }};
        --cv-header-gap: {{ (int) ($design['header_gap'] ?? 9) }}px;
        --cv-margin: {{ (int) ($design['margin_mm'] ?? 13) }}mm;
        --cv-margin-top: {{ (int) ($design['margin_top_mm'] ?? 16) }}mm;
        --cv-margin-bottom: {{ (int) ($design['margin_bottom_mm'] ?? 14) }}mm;
        --cv-sidebar-w: {{ (int) ($design['sidebar_width'] ?? 32) }}%;
        --cv-section-gap: {{ (int) ($design['section_gap'] ?? 20) }}px;
        --cv-item-gap: {{ (int) ($design['item_gap'] ?? 12) }}px;
        --cv-bullet-gap: {{ (int) ($design['bullet_gap'] ?? 4) }}px;
        --cv-rule: color-mix(in srgb, var(--cv-primary) 16%, transparent);

        box-sizing: border-box;
        width: {{ ($design['page_format'] ?? 'A4') === 'letter' ? '215.9mm' : '210mm' }};
        min-height: {{ ($design['page_format'] ?? 'A4') === 'letter' ? '279.4mm' : '297mm' }};
        background: #ffffff;
        color: var(--cv-text);
        font-family: var(--cv-font-body);
        font-size: calc(9.2pt * var(--cv-scale));
        line-height: var(--cv-lh);
        letter-spacing: -0.004em;
        position: relative;
        overflow-wrap: break-word;
        word-break: break-word;
        orphans: 3;
        widows: 3;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .cv-sheet *, .cv-sheet *::before, .cv-sheet *::after {
        box-sizing: border-box;
    }

    .cv-sheet h1, .cv-sheet h2, .cv-sheet h3, .cv-sheet h4 {
        font-family: var(--cv-font-heading);
        margin: 0;
        color: var(--cv-primary);
    }

    .cv-sheet p {
        margin: 0;
    }

    .cv-sheet a {
        color: inherit;
        text-decoration: none;
    }

    .cv-sheet a:hover {
        text-decoration: underline;
    }

    /* Photos */
    .cv-photo {
        object-fit: cover;
        object-position: center top;
        display: block;
        flex-shrink: 0;
    }
    .cv-photo--circle { border-radius: 9999px; }
    .cv-photo--rounded { border-radius: 10px; }
    .cv-photo--square { border-radius: 2px; }

    /* Icons & Contact Rows */
    .cv-icon {
        width: 11px;
        height: 11px;
        flex-shrink: 0;
        opacity: 0.85;
    }

    .cv-contact-list {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 14px;
        font-size: 0.83em;
        color: var(--cv-muted);
    }

    .cv-contact-list--stack {
        flex-direction: column;
        align-items: flex-start;
        gap: 7px;
    }

    .cv-contact-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        line-height: 1.3;
    }

    .cv-contact-icon-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 9999px;
        background: color-mix(in srgb, var(--cv-accent) 9%, transparent);
        border: 1px solid color-mix(in srgb, var(--cv-accent) 24%, transparent);
        color: var(--cv-accent);
    }

    .cv-sidebar-socials .cv-contact-list {
        font-size: 0.8em;
        color: var(--cv-text);
    }
    .cv-sidebar-socials .cv-icon {
        color: var(--cv-accent);
        opacity: 1;
    }

    /* Vertical Rhythm — Loi de proximité typographique */
    .cv-section {
        margin: 0 0 var(--cv-section-gap) 0;
    }
    .cv-section:last-child {
        margin-bottom: 0;
    }

    .cv-page-break {
        break-before: page;
        page-break-before: always;
        margin-top: 12px;
        padding-top: 10mm;
    }

    /* Divider System (piloté par design.divider_style) */
    .cv-section-title {
        font-weight: 700;
        color: var(--cv-primary);
        break-after: avoid;
        page-break-after: avoid;
    }

    /* 1. none — Épuré typographique (comme les CV modernes Word / Figma) */
    .cv-div-none .cv-section-title {
        font-size: 1.06em;
        letter-spacing: -0.015em;
        text-transform: none;
        padding: 0;
        border: none;
        margin: 0 0 10px 0;
    }

    /* 2. underline-thin — Filet fin aéré sous le titre */
    .cv-div-underline-thin .cv-section-title {
        font-size: 0.84em;
        text-transform: uppercase;
        letter-spacing: 0.11em;
        padding: 0 0 6px 0;
        margin: 0 0 11px 0;
        border-bottom: 1px solid var(--cv-rule);
    }

    /* 3. top-rule — Ligne horizontale aérée AU-DESSUS de la section */
    .cv-div-top-rule .cv-section-title {
        font-size: 0.84em;
        text-transform: uppercase;
        letter-spacing: 0.11em;
        padding: 0;
        margin: 0 0 10px 0;
        border: none;
    }
    .cv-div-top-rule .cv-section + .cv-section {
        border-top: 1px solid var(--cv-rule);
        padding-top: calc(var(--cv-section-gap) * 0.82);
        margin-top: calc(var(--cv-section-gap) * 0.82);
    }

    /* 4. accent-bar — Barre verticale d'accent gauche */
    .cv-div-accent-bar .cv-section-title {
        font-size: 0.86em;
        text-transform: uppercase;
        letter-spacing: 0.09em;
        border: none;
        border-left: 3px solid var(--cv-accent);
        padding: 1px 0 1px 9px;
        margin: 0 0 11px 0;
    }

    /* Summary & Items */
    .cv-summary-text {
        font-size: 0.93em;
        color: var(--cv-text);
        line-height: var(--cv-summary-lh);
    }

    .cv-item {
        margin-bottom: var(--cv-item-gap);
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .cv-item:last-child {
        margin-bottom: 0;
    }

    .cv-item-header {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 12px;
    }

    .cv-item-title {
        font-size: 0.96em;
        font-weight: 700;
        color: var(--cv-primary);
        line-height: 1.3;
    }

    .cv-item-date {
        font-size: 0.78em;
        font-weight: 500;
        color: var(--cv-muted);
        white-space: nowrap;
        flex-shrink: 0;
    }

    .cv-item-subtitle {
        font-size: 0.87em;
        font-weight: 600;
        color: var(--cv-accent);
        margin-top: 2px;
        line-height: 1.32;
    }

    .cv-item-meta {
        font-size: 0.8em;
        color: var(--cv-muted);
        margin-top: 2px;
        line-height: 1.35;
    }

    .cv-item-desc {
        margin-top: 4px;
        font-size: 0.88em;
        color: var(--cv-text);
        line-height: var(--cv-lh);
    }

    .cv-bullets {
        margin: 5px 0 0 0;
        padding-left: 15px;
        list-style: disc;
    }

    .cv-bullets li {
        margin-bottom: var(--cv-bullet-gap);
        font-size: 0.88em;
        line-height: var(--cv-lh);
    }
    .cv-bullets li:last-child {
        margin-bottom: 0;
    }

    .cv-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 4px 5px;
        margin-top: 6px;
    }

    .cv-tag {
        display: inline-block;
        padding: 1.5px 7px;
        border-radius: 9999px;
        font-size: 0.72em;
        font-weight: 600;
        background: color-mix(in srgb, var(--cv-accent) 10%, transparent);
        color: var(--cv-accent);
        border: 1px solid color-mix(in srgb, var(--cv-accent) 22%, transparent);
        line-height: 1.35;
    }

    .cv-tags--subtle .cv-tag {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
        font-weight: 500;
    }

    .cv-tags--text {
        display: block;
        font-size: 0.74em;
        color: var(--cv-muted);
        letter-spacing: 0.01em;
    }

    .cv-tags--hidden {
        display: none;
    }

    /* Timeline verticale professionnelle (zéro trait dans les nœuds creux) */
    .cv-timeline {
        position: relative;
        padding-left: 18px;
        margin-left: 2px;
    }
    .cv-timeline > .cv-item {
        position: relative;
    }
    .cv-timeline > .cv-item::before {
        content: "";
        position: absolute;
        left: -18px;
        top: 4.5px;
        width: 9px;
        height: 9px;
        border-radius: 9999px;
        background: #ffffff;
        border: 1.75px solid var(--cv-primary);
        z-index: 2;
    }
    .cv-timeline > .cv-item::after {
        content: "";
        position: absolute;
        left: -14.1px;
        top: 13.5px;
        bottom: calc(var(--cv-item-gap) * -1 - 4.5px);
        width: 1.25px;
        background: color-mix(in srgb, var(--cv-primary) 38%, transparent);
        z-index: 1;
    }
    .cv-timeline > .cv-item:last-child::after {
        bottom: 2px;
    }
    .cv-timeline--solid > .cv-item::before {
        background: var(--cv-primary);
        border-color: var(--cv-primary);
        width: 8px;
        height: 8px;
        left: -17.5px;
    }
    .cv-timeline--solid > .cv-item::after {
        top: 12.5px;
        left: -14.1px;
    }
    .cv-timeline > .cv-item .cv-item-title {
        color: var(--cv-primary);
    }
    .cv-timeline-role-accent > .cv-item .cv-item-title {
        color: var(--cv-accent);
    }
    .cv-timeline-role-accent > .cv-item .cv-item-subtitle {
        color: var(--cv-primary);
        font-weight: 700;
    }

    /* Skills Layouts */
    .cv-skills-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px 20px;
    }
    .cv-skills-bullets {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .cv-skill-row {
        margin-bottom: 8px;
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .cv-skills-grid-2 .cv-skill-row,
    .cv-skills-bullets .cv-skill-row {
        margin-bottom: 0;
    }
    .cv-skill-row:last-child { margin-bottom: 0; }

    .cv-skill-cat {
        font-size: 0.86em;
        font-weight: 700;
        color: var(--cv-primary);
        margin-bottom: 3px;
        line-height: 1.28;
    }
    .cv-skills-grid-2 .cv-skill-cat {
        color: var(--cv-accent);
    }

    .cv-skill-text {
        font-size: 0.84em;
        color: var(--cv-text);
        line-height: calc(var(--cv-lh) - 0.02);
    }

    .cv-skill-ul {
        margin: 3px 0 0 0;
        padding-left: 14px;
        list-style: disc;
        font-size: 0.83em;
        color: var(--cv-text);
    }
    .cv-skill-ul li {
        margin-bottom: 2px;
        line-height: 1.35;
    }

    .cv-bar-track {
        width: 100%;
        height: 4px;
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.12);
        overflow: hidden;
        margin-top: 4px;
    }
    .cv-bar-fill {
        height: 100%;
        border-radius: 9999px;
        background: var(--cv-accent);
    }

    .cv-dots {
        display: inline-flex;
        gap: 3.5px;
        align-items: center;
    }
    .cv-dot {
        width: 7px;
        height: 7px;
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.15);
    }
    .cv-dot--on {
        background: var(--cv-primary);
    }

    .cv-lang-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-bottom: 7px;
        font-size: 0.86em;
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .cv-lang-row:last-child { margin-bottom: 0; }

    .cv-impact {
        display: inline-block;
        margin-top: 4px;
        padding: 2px 7px;
        border-radius: 4px;
        font-size: 0.77em;
        font-weight: 700;
        background: color-mix(in srgb, var(--cv-accent) 10%, transparent);
        color: var(--cv-primary);
    }

    /* Dark sidebar automatic contrast */
    .cv-is-dark {
        color: rgba(255, 255, 255, 0.88);
    }
    .cv-is-dark h1,
    .cv-is-dark h2,
    .cv-is-dark h3,
    .cv-is-dark .cv-section-title,
    .cv-is-dark .cv-item-title,
    .cv-is-dark .cv-skill-cat,
    .cv-is-dark .cv-impact {
        color: #ffffff;
    }
    .cv-is-dark .cv-contact-list,
    .cv-is-dark .cv-item-date,
    .cv-is-dark .cv-item-meta,
    .cv-is-dark .cv-skill-text,
    .cv-is-dark .cv-skill-ul,
    .cv-is-dark .cv-summary-text,
    .cv-is-dark .cv-item-desc,
    .cv-is-dark .cv-bullets li {
        color: rgba(255, 255, 255, 0.82);
    }
    .cv-is-dark .cv-item-subtitle {
        color: #93c5fd;
    }
    .cv-is-dark .cv-section-title {
        border-bottom-color: rgba(255, 255, 255, 0.24);
    }
    .cv-is-dark .cv-section + .cv-section {
        border-top-color: rgba(255, 255, 255, 0.16);
    }
    .cv-is-dark .cv-bar-track {
        background: rgba(255, 255, 255, 0.18);
    }
    .cv-is-dark .cv-dot {
        background: rgba(255, 255, 255, 0.22);
    }
    .cv-is-dark .cv-dot--on {
        background: var(--cv-accent);
    }
    .cv-is-dark .cv-tag {
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
        border-color: rgba(255, 255, 255, 0.22);
    }

    /* =====================================================================
       TEMPLATE 1 — TIMELINE & BANDEAU (inspiré CV_2026-06-06)
       ===================================================================== */
    .cv-tpl-timeline-ribbon {
        padding: 0;
        background: #ffffff;
    }
    .cv-tpl-timeline-ribbon .cv-tr-header {
        display: flex;
        align-items: stretch;
        background: #ffffff;
    }
    .cv-tpl-timeline-ribbon .cv-tr-photo-col {
        width: var(--cv-sidebar-w);
        flex-shrink: 0;
        background: var(--cv-sidebar-bg);
        display: flex;
    }
    .cv-tpl-timeline-ribbon .cv-tr-photo-col img {
        width: 100%;
        height: 100%;
        min-height: 148px;
        max-height: 192px;
        object-fit: cover;
        object-position: center top;
        display: block;
    }
    .cv-tpl-timeline-ribbon .cv-tr-intro {
        flex: 1;
        min-width: 0;
        padding: var(--cv-margin-top) var(--cv-margin) 18px 22px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .cv-tpl-timeline-ribbon.cv-no-photo .cv-tr-intro {
        padding: var(--cv-margin-top) var(--cv-margin) 18px var(--cv-margin);
    }
    .cv-tpl-timeline-ribbon .cv-name {
        font-size: 1.9em;
        font-weight: 800;
        letter-spacing: -0.025em;
        line-height: 1.1;
    }
    .cv-tpl-timeline-ribbon .cv-headline {
        font-size: 1.04em;
        font-weight: 700;
        color: var(--cv-accent);
        margin-top: calc(var(--cv-header-gap) * 0.65);
    }
    .cv-tpl-timeline-ribbon .cv-tr-summary {
        margin-top: var(--cv-header-gap);
        font-size: 0.87em;
        color: var(--cv-text);
        line-height: var(--cv-summary-lh);
    }
    .cv-tpl-timeline-ribbon .cv-tr-ribbon {
        border-top: 1px solid color-mix(in srgb, var(--cv-accent) 32%, transparent);
        border-bottom: 1px solid color-mix(in srgb, var(--cv-accent) 32%, transparent);
        padding: 9px var(--cv-margin);
        background: #fafcff;
    }
    .cv-tpl-timeline-ribbon .cv-tr-ribbon .cv-contact-list {
        justify-content: center;
        gap: 5px 12px;
        font-size: 0.77em;
        color: var(--cv-primary);
    }
    .cv-tpl-timeline-ribbon .cv-tr-ribbon .cv-icon {
        color: var(--cv-accent);
        opacity: 1;
        width: 10px;
        height: 10px;
    }
    .cv-tpl-timeline-ribbon .cv-tr-body {
        display: flex;
        align-items: stretch;
        background: linear-gradient(to right, var(--cv-sidebar-bg) 0%, var(--cv-sidebar-bg) var(--cv-sidebar-w), #ffffff var(--cv-sidebar-w), #ffffff 100%);
    }
    .cv-tpl-timeline-ribbon .cv-sidebar {
        width: var(--cv-sidebar-w);
        flex-shrink: 0;
        padding: 18px 16px var(--cv-margin-bottom) var(--cv-margin);
    }
    .cv-tpl-timeline-ribbon .cv-main {
        flex: 1;
        min-width: 0;
        padding: 18px var(--cv-margin) var(--cv-margin-bottom) 22px;
    }

    /* =====================================================================
       TEMPLATE 2 — ÉDITORIAL TIMELINE (inspiré CV_2024-08-12)
       ===================================================================== */
    .cv-tpl-organic-timeline {
        padding: 0;
        background: #ffffff;
    }
    .cv-tpl-organic-timeline .cv-ot-header {
        position: relative;
        overflow: hidden;
        padding: var(--cv-margin-top) var(--cv-margin) 18px var(--cv-margin);
        display: flex;
        align-items: center;
        gap: 22px;
        border-bottom: 1px solid rgba(15, 23, 42, 0.08);
        background: radial-gradient(circle at 82% -10%, color-mix(in srgb, var(--cv-primary) 7%, transparent) 0%, transparent 56%);
    }
    .cv-tpl-organic-timeline.cv-no-photo .cv-ot-header {
        display: block;
    }
    .cv-tpl-organic-timeline .cv-name {
        font-size: 2.0em;
        font-weight: 800;
        letter-spacing: -0.025em;
        line-height: 1.08;
        color: var(--cv-primary);
    }
    .cv-tpl-organic-timeline .cv-headline {
        font-size: 0.96em;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: var(--cv-muted);
        margin-top: calc(var(--cv-header-gap) * 0.65);
    }
    .cv-tpl-organic-timeline .cv-ot-summary {
        margin-top: var(--cv-header-gap);
        font-size: 0.88em;
        line-height: var(--cv-summary-lh);
        color: var(--cv-text);
        max-width: 96%;
    }
    .cv-tpl-organic-timeline .cv-ot-body {
        display: flex;
        align-items: stretch;
        padding-top: 18px;
    }
    .cv-tpl-organic-timeline .cv-sidebar {
        width: var(--cv-sidebar-w);
        flex-shrink: 0;
        padding: 0 18px var(--cv-margin-bottom) var(--cv-margin);
        border-right: 1px solid rgba(15, 23, 42, 0.08);
    }
    .cv-tpl-organic-timeline .cv-main {
        flex: 1;
        min-width: 0;
        padding: 0 var(--cv-margin) var(--cv-margin-bottom) 22px;
    }

    /* =====================================================================
       TEMPLATE 3 — HARVARD / ATS PURE
       ===================================================================== */
    .cv-tpl-harvard-ats {
        padding: var(--cv-margin-top) var(--cv-margin) var(--cv-margin-bottom) var(--cv-margin);
    }
    .cv-tpl-harvard-ats .cv-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding-bottom: 12px;
        margin-bottom: var(--cv-section-gap);
        border-bottom: 1.5px solid var(--cv-primary);
    }
    .cv-tpl-harvard-ats.cv-no-photo .cv-header {
        display: block;
        text-align: center;
    }
    .cv-tpl-harvard-ats.cv-no-photo .cv-contact-list {
        justify-content: center;
    }
    .cv-tpl-harvard-ats .cv-name {
        font-size: 1.95em;
        font-weight: 700;
        letter-spacing: -0.01em;
    }
    .cv-tpl-harvard-ats .cv-headline {
        font-size: 0.96em;
        color: var(--cv-muted);
        margin-top: calc(var(--cv-header-gap) * 0.65);
    }
    .cv-tpl-harvard-ats .cv-contact-list {
        margin-top: var(--cv-header-gap);
    }
    .cv-tpl-harvard-ats .cv-tags--subtle .cv-tag {
        background: transparent;
        border: 1px solid #d1d5db;
        color: var(--cv-text);
    }

    /* =====================================================================
       TEMPLATE 4 — EXECUTIVE DIRIGEANT (Sobre, haute autorité)
       ===================================================================== */
    .cv-tpl-executive {
        padding: 0;
        border-top: 5px solid var(--cv-accent);
    }
    .cv-tpl-executive .cv-exec-header {
        padding: var(--cv-margin-top) var(--cv-margin) 14px var(--cv-margin);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }
    .cv-tpl-executive .cv-name {
        font-size: 2.1em;
        font-weight: 800;
        letter-spacing: -0.03em;
        line-height: 1.06;
    }
    .cv-tpl-executive .cv-headline {
        font-size: 1.02em;
        font-weight: 600;
        color: var(--cv-accent);
        margin-top: calc(var(--cv-header-gap) * 0.65);
    }
    .cv-tpl-executive .cv-tagline {
        font-size: 0.85em;
        color: var(--cv-muted);
        margin-top: calc(var(--cv-header-gap) * 0.65);
    }
    .cv-tpl-executive .cv-exec-contact {
        padding: 8px var(--cv-margin);
        border-top: 1px solid var(--cv-rule);
        border-bottom: 1px solid var(--cv-rule);
        background: #fafbfc;
    }
    .cv-tpl-executive .cv-kpi-strip {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(95px, 1fr));
        gap: 10px;
        padding: 14px var(--cv-margin) 0 var(--cv-margin);
    }
    .cv-tpl-executive .cv-kpi-box {
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-left: 3px solid var(--cv-accent);
        border-radius: 4px;
        padding: 7px 10px;
        background: #f8fafc;
        break-inside: avoid;
    }
    .cv-tpl-executive .cv-kpi-val {
        font-family: var(--cv-font-heading);
        font-size: 1.15em;
        font-weight: 800;
        color: var(--cv-primary);
        line-height: 1.15;
    }
    .cv-tpl-executive .cv-kpi-lbl {
        font-size: 0.72em;
        color: var(--cv-muted);
        margin-top: 2px;
    }
    .cv-tpl-executive .cv-body {
        padding: 18px var(--cv-margin) var(--cv-margin-bottom) var(--cv-margin);
    }

    /* =====================================================================
       TEMPLATE 5 — MODERN SPLIT LEFT (fond continu multi-pages)
       ===================================================================== */
    .cv-tpl-modern-left {
        display: flex;
        align-items: stretch;
        padding: 0;
        background: linear-gradient(to right, var(--cv-sidebar-bg) 0%, var(--cv-sidebar-bg) var(--cv-sidebar-w), #ffffff var(--cv-sidebar-w), #ffffff 100%);
    }
    .cv-tpl-modern-left .cv-sidebar {
        width: var(--cv-sidebar-w);
        flex-shrink: 0;
        padding: var(--cv-margin-top) 16px var(--cv-margin-bottom) var(--cv-margin);
    }
    .cv-tpl-modern-left .cv-main {
        flex: 1;
        min-width: 0;
        padding: var(--cv-margin-top) var(--cv-margin) var(--cv-margin-bottom) 22px;
    }
    .cv-tpl-modern-left .cv-name {
        font-size: 1.85em;
        font-weight: 800;
        letter-spacing: -0.025em;
        line-height: 1.1;
    }
    .cv-tpl-modern-left .cv-headline {
        font-size: 0.96em;
        font-weight: 600;
        color: var(--cv-accent);
        margin-top: calc(var(--cv-header-gap) * 0.65);
    }

    /* =====================================================================
       TEMPLATE 6 — MODERN SPLIT RIGHT (fond continu multi-pages)
       ===================================================================== */
    .cv-tpl-modern-right {
        display: flex;
        align-items: stretch;
        padding: 0;
        background: linear-gradient(to left, var(--cv-sidebar-bg) 0%, var(--cv-sidebar-bg) var(--cv-sidebar-w), #ffffff var(--cv-sidebar-w), #ffffff 100%);
    }
    .cv-tpl-modern-right .cv-main {
        flex: 1;
        min-width: 0;
        padding: var(--cv-margin-top) 22px var(--cv-margin-bottom) var(--cv-margin);
    }
    .cv-tpl-modern-right .cv-sidebar {
        width: var(--cv-sidebar-w);
        flex-shrink: 0;
        border-left: 1px solid rgba(15, 23, 42, 0.08);
        padding: var(--cv-margin-top) var(--cv-margin) var(--cv-margin-bottom) 16px;
    }
    .cv-tpl-modern-right .cv-name {
        font-size: 1.95em;
        font-weight: 800;
        letter-spacing: -0.03em;
        line-height: 1.08;
    }
    .cv-tpl-modern-right .cv-headline {
        font-size: 1em;
        font-weight: 600;
        color: var(--cv-accent);
        margin-top: calc(var(--cv-header-gap) * 0.65);
    }

    /* =====================================================================
       TEMPLATE 7 — SWISS GRID MINIMAL (air généreux sous chaque filet)
       ===================================================================== */
    .cv-tpl-swiss-grid {
        padding: var(--cv-margin-top) var(--cv-margin) var(--cv-margin-bottom) var(--cv-margin);
    }
    .cv-tpl-swiss-grid .cv-swiss-header {
        display: grid;
        grid-template-columns: 27% 1fr;
        gap: 18px;
        align-items: end;
        padding-bottom: 16px;
        border-bottom: 2px solid var(--cv-primary);
        margin-bottom: 0;
    }
    .cv-tpl-swiss-grid .cv-name {
        font-size: 2.15em;
        font-weight: 800;
        letter-spacing: -0.04em;
        line-height: 1.0;
    }
    .cv-tpl-swiss-grid .cv-headline {
        font-size: 0.96em;
        font-weight: 600;
        color: var(--cv-accent);
        margin-top: calc(var(--cv-header-gap) * 0.65);
    }
    .cv-tpl-swiss-grid .cv-swiss-row {
        display: grid;
        grid-template-columns: 27% 1fr;
        gap: 18px;
        padding-top: calc(var(--cv-section-gap) * 0.85);
        padding-bottom: calc(var(--cv-section-gap) * 0.85);
        border-bottom: 1px solid rgba(0, 0, 0, 0.12);
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .cv-tpl-swiss-grid .cv-swiss-row--flow {
        break-inside: auto;
        page-break-inside: auto;
    }
    .cv-tpl-swiss-grid .cv-swiss-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .cv-tpl-swiss-grid .cv-swiss-label {
        font-family: var(--cv-font-heading);
        font-size: 0.78em;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.11em;
        color: var(--cv-primary);
        padding-top: 2px;
        break-after: avoid;
    }

    /* =====================================================================
       TEMPLATE 8 — KORA EDITORIAL
       ===================================================================== */
    .cv-tpl-kora-editorial {
        padding: var(--cv-margin-top) var(--cv-margin) var(--cv-margin-bottom) var(--cv-margin);
        background: #f5f5e9;
    }
    .cv-tpl-kora-editorial .cv-kora-header {
        background: var(--cv-primary);
        color: #ffffff;
        border-radius: 14px;
        padding: 18px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 14px;
    }
    .cv-tpl-kora-editorial .cv-name {
        font-size: 1.92em;
        font-weight: 800;
        letter-spacing: -0.03em;
        color: #ffffff;
        line-height: 1.08;
    }
    .cv-tpl-kora-editorial .cv-headline {
        font-size: 0.96em;
        font-weight: 600;
        color: #60a5fa;
        margin-top: calc(var(--cv-header-gap) * 0.65);
    }
    .cv-tpl-kora-editorial .cv-kora-grid {
        display: flex;
        gap: 12px;
        align-items: stretch;
    }
    .cv-tpl-kora-editorial .cv-kora-side {
        width: var(--cv-sidebar-w);
        flex-shrink: 0;
        background: var(--cv-sidebar-bg);
        border: 1px solid rgba(13, 17, 24, 0.08);
        border-radius: 14px;
        padding: 16px 14px;
    }
    .cv-tpl-kora-editorial .cv-kora-main {
        flex: 1;
        min-width: 0;
        background: #ffffff;
        border: 1px solid rgba(13, 17, 24, 0.08);
        border-radius: 14px;
        padding: 18px 20px;
    }

    /* =====================================================================
       TEMPLATE 9 — TECH / PRODUCT COMPACT (fond continu multi-pages)
       ===================================================================== */
    .cv-tpl-tech-compact {
        padding: 0;
        background: linear-gradient(to right, var(--cv-sidebar-bg) 0%, var(--cv-sidebar-bg) var(--cv-sidebar-w), #ffffff var(--cv-sidebar-w), #ffffff 100%);
    }
    .cv-tpl-tech-compact .cv-tech-header {
        padding: var(--cv-margin-top) var(--cv-margin) 16px var(--cv-margin);
        border-bottom: 3px solid var(--cv-accent);
        background: var(--cv-primary);
        color: #ffffff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
    }
    .cv-tpl-tech-compact .cv-name {
        font-size: 1.75em;
        font-weight: 700;
        color: #ffffff;
        letter-spacing: -0.025em;
    }
    .cv-tpl-tech-compact .cv-headline {
        font-size: 0.9em;
        color: #a5b4fc;
        font-weight: 500;
        margin-top: calc(var(--cv-header-gap) * 0.55);
    }
    .cv-tpl-tech-compact .cv-tech-grid {
        display: flex;
        align-items: stretch;
    }
    .cv-tpl-tech-compact .cv-sidebar {
        width: var(--cv-sidebar-w);
        flex-shrink: 0;
        border-right: 1px solid rgba(15, 23, 42, 0.08);
        padding: 15px 14px var(--cv-margin-bottom) var(--cv-margin);
    }
    .cv-tpl-tech-compact .cv-main {
        flex: 1;
        min-width: 0;
        padding: 15px var(--cv-margin) var(--cv-margin-bottom) 18px;
    }

    @media print {
        html, body {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .cv-print-toolbar {
            display: none !important;
        }
        .cv-print-canvas {
            padding: 0 !important;
            background: #ffffff !important;
            display: block !important;
        }
        .cv-sheet {
            box-shadow: none !important;
            margin: 0 !important;
            border-radius: 0 !important;
        }
        .cv-page-break {
            padding-top: var(--cv-margin-top) !important;
            margin-top: 0 !important;
        }
        .cv-tpl-timeline-ribbon .cv-tr-body {
            box-decoration-break: clone;
            -webkit-box-decoration-break: clone;
        }
    }
</style>
