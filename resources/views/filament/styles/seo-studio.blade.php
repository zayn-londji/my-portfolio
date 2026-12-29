<style>
    :root {
        --zseo-surface: #ffffff;
        --zseo-surface-soft: #f8fafc;
        --zseo-border: rgba(15, 23, 42, 0.09);
        --zseo-border-strong: rgba(15, 23, 42, 0.16);
        --zseo-text: #0f172a;
        --zseo-text-muted: #64748b;
        --zseo-track: rgba(15, 23, 42, 0.08);
        --zseo-link: #2563eb;
        --zseo-link-hover-bg: rgba(37, 99, 235, 0.08);

        --zseo-ok-bg: rgba(16, 185, 129, 0.12);
        --zseo-ok-fg: #047857;
        --zseo-ok-bar: #10b981;

        --zseo-blue-bg: rgba(37, 99, 235, 0.12);
        --zseo-blue-fg: #1d4ed8;
        --zseo-blue-bar: #2563eb;

        --zseo-warn-bg: rgba(245, 158, 11, 0.14);
        --zseo-warn-fg: #b45309;
        --zseo-warn-bar: #f59e0b;

        --zseo-err-bg: rgba(239, 68, 68, 0.12);
        --zseo-err-fg: #b91c1c;
        --zseo-err-bar: #ef4444;

        --zseo-info-bg: rgba(100, 116, 139, 0.12);
        --zseo-info-fg: #475569;

        --zseo-code-bg: #0b1120;
        --zseo-code-fg: #e2e8f0;
    }

    .dark {
        --zseo-surface: rgba(255, 255, 255, 0.03);
        --zseo-surface-soft: rgba(255, 255, 255, 0.045);
        --zseo-border: rgba(255, 255, 255, 0.09);
        --zseo-border-strong: rgba(255, 255, 255, 0.18);
        --zseo-text: #f8fafc;
        --zseo-text-muted: #94a3b8;
        --zseo-track: rgba(255, 255, 255, 0.09);
        --zseo-link: #60a5fa;
        --zseo-link-hover-bg: rgba(96, 165, 250, 0.14);

        --zseo-ok-bg: rgba(16, 185, 129, 0.16);
        --zseo-ok-fg: #6ee7b7;
        --zseo-ok-bar: #34d399;

        --zseo-blue-bg: rgba(59, 130, 246, 0.18);
        --zseo-blue-fg: #93c5fd;
        --zseo-blue-bar: #3b82f6;

        --zseo-warn-bg: rgba(245, 158, 11, 0.16);
        --zseo-warn-fg: #fcd34d;
        --zseo-warn-bar: #fbbf24;

        --zseo-err-bg: rgba(239, 68, 68, 0.18);
        --zseo-err-fg: #fca5a5;
        --zseo-err-bar: #f87171;

        --zseo-info-bg: rgba(148, 163, 184, 0.15);
        --zseo-info-fg: #cbd5e1;

        --zseo-code-bg: #020617;
        --zseo-code-fg: #e2e8f0;
    }

    .zseo-page-form {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .zseo-form-actions {
        display: flex;
        justify-content: flex-end;
    }

    .zseo-stack {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .zseo-kpi-grid {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        gap: 1rem;
    }

    @media (min-width: 640px) {
        .zseo-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (min-width: 1024px) {
        .zseo-kpi-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }

    .zseo-card {
        background: var(--zseo-surface);
        border: 1px solid var(--zseo-border);
        border-radius: 1rem;
        padding: 1.3rem 1.35rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .dark .zseo-card {
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
    }

    .zseo-kpi-sub {
        margin: 0.55rem 0 0;
        font-size: 0.72rem;
        color: var(--zseo-text-muted);
        line-height: 1.35;
    }

    .zseo-kpi-label {
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.01em;
        color: var(--zseo-text-muted);
        margin: 0;
    }

    .zseo-kpi-row {
        margin-top: 0.625rem;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.625rem;
    }

    .zseo-kpi-value {
        font-size: 1.875rem;
        line-height: 1.1;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: var(--zseo-text);
    }

    .zseo-kpi-value.is-emerald { color: var(--zseo-ok-fg); }
    .zseo-kpi-value.is-blue { color: var(--zseo-blue-fg); }
    .zseo-kpi-value.is-amber { color: var(--zseo-warn-fg); }
    .zseo-kpi-value.is-rose { color: var(--zseo-err-fg); }

    .zseo-progress {
        margin-top: 0.85rem;
        height: 6px;
        width: 100%;
        border-radius: 9999px;
        background: var(--zseo-track);
        overflow: hidden;
    }

    .zseo-progress-bar {
        height: 100%;
        border-radius: 9999px;
        transition: width 0.25s ease;
    }

    .zseo-progress-bar.is-emerald { background: var(--zseo-ok-bar); }
    .zseo-progress-bar.is-blue { background: var(--zseo-blue-bar); }
    .zseo-progress-bar.is-amber { background: var(--zseo-warn-bar); }
    .zseo-progress-bar.is-rose { background: var(--zseo-err-bar); }

    .zseo-split {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.25rem;
        align-items: start;
    }

    @media (min-width: 1024px) {
        .zseo-split {
            grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
        }
    }

    .zseo-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        padding-bottom: 0.875rem;
        margin-bottom: 0.25rem;
        border-bottom: 1px solid var(--zseo-border);
    }

    .zseo-card-title {
        font-size: 0.9rem;
        font-weight: 700;
        color: var(--zseo-text);
        margin: 0;
    }

    .zseo-summary-pills {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.4rem;
    }

    .zseo-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.2rem 0.6rem;
        border-radius: 9999px;
        font-size: 0.6875rem;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
    }

    .zseo-pill.is-emerald { background: var(--zseo-ok-bg); color: var(--zseo-ok-fg); }
    .zseo-pill.is-blue { background: var(--zseo-blue-bg); color: var(--zseo-blue-fg); }
    .zseo-pill.is-amber,
    .zseo-pill.is-warning { background: var(--zseo-warn-bg); color: var(--zseo-warn-fg); }
    .zseo-pill.is-rose,
    .zseo-pill.is-error { background: var(--zseo-err-bg); color: var(--zseo-err-fg); }
    .zseo-pill.is-info { background: var(--zseo-info-bg); color: var(--zseo-info-fg); }

    .zseo-cat-chip {
        display: inline-flex;
        align-items: center;
        padding: 0.18rem 0.55rem;
        border-radius: 0.4rem;
        border: 1px solid var(--zseo-border);
        background: var(--zseo-surface-soft);
        font-size: 0.6875rem;
        font-weight: 600;
        color: var(--zseo-text-muted);
        white-space: nowrap;
    }

    .zseo-check-list {
        display: flex;
        flex-direction: column;
    }

    .zseo-check-item {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.85rem 0;
        border-bottom: 1px solid var(--zseo-border);
    }

    .zseo-check-item:last-child {
        border-bottom: none;
        padding-bottom: 0.25rem;
    }

    .zseo-icon {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 700;
        margin-top: 0.1rem;
    }

    .zseo-icon-ok { background: var(--zseo-ok-bg); color: var(--zseo-ok-fg); }
    .zseo-icon-warn { background: var(--zseo-warn-bg); color: var(--zseo-warn-fg); }

    .zseo-check-body {
        min-width: 0;
        flex: 1;
    }

    .zseo-check-title {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--zseo-text);
        line-height: 1.35;
        margin: 0;
    }

    .zseo-check-detail {
        font-size: 0.75rem;
        color: var(--zseo-text-muted);
        line-height: 1.45;
        margin: 0.2rem 0 0;
    }

    .zseo-issues-scroll {
        max-height: 520px;
        overflow-y: auto;
        padding-right: 0.25rem;
    }

    .zseo-issues-scroll::-webkit-scrollbar {
        width: 6px;
    }

    .zseo-issues-scroll::-webkit-scrollbar-thumb {
        background: var(--zseo-border-strong);
        border-radius: 9999px;
    }

    .zseo-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem;
        padding: 0.65rem 0 0.75rem;
        margin-bottom: 0.25rem;
        border-bottom: 1px solid var(--zseo-border);
    }

    .zseo-filter-pill {
        cursor: pointer;
        border: 1px solid var(--zseo-border);
        background: var(--zseo-surface-soft);
        color: var(--zseo-text-muted);
        border-radius: 9999px;
        padding: 0.26rem 0.7rem;
        font-size: 0.7rem;
        font-weight: 600;
        line-height: 1.3;
        transition: all 0.15s ease;
    }

    .zseo-filter-pill:hover {
        border-color: var(--zseo-border-strong);
        color: var(--zseo-text);
    }

    .zseo-filter-pill.is-active {
        background: var(--zseo-blue-bar);
        border-color: var(--zseo-blue-bar);
        color: #ffffff;
    }

    .zseo-issue-row {
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        padding: 0.85rem 0.65rem;
        margin: 0 -0.4rem;
        border-radius: 0.65rem;
        border-bottom: 1px solid var(--zseo-border);
        transition: background 0.15s ease;
    }

    .zseo-issue-row:hover {
        background: var(--zseo-surface-soft);
    }

    .zseo-issue-row:last-child {
        border-bottom: none;
        padding-bottom: 0.25rem;
    }

    @media (min-width: 640px) {
        .zseo-issue-row {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
    }

    .zseo-issue-main {
        min-width: 0;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .zseo-issue-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.45rem;
    }

    .zseo-issue-title {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--zseo-text);
        line-height: 1.35;
        margin: 0;
        word-break: break-word;
    }

    .zseo-issue-detail {
        font-size: 0.75rem;
        color: var(--zseo-text-muted);
        line-height: 1.45;
        margin: 0;
    }

    .zseo-action-btn {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.38rem 0.85rem;
        border-radius: 9999px;
        border: 1px solid var(--zseo-border-strong);
        background: var(--zseo-surface-soft);
        color: var(--zseo-link);
        font-size: 0.75rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .zseo-action-btn:hover {
        background: var(--zseo-link-hover-bg);
        border-color: var(--zseo-link);
    }

    .zseo-empty-ok {
        margin-top: 0.75rem;
        padding: 1rem 1.1rem;
        border-radius: 0.75rem;
        background: var(--zseo-ok-bg);
        border: 1px solid rgba(16, 185, 129, 0.28);
        color: var(--zseo-ok-fg);
        font-size: 0.85rem;
        font-weight: 500;
    }

    /* SERP Preview */
    .zseo-serp-card {
        background: var(--zseo-surface);
        border: 1px solid var(--zseo-border);
        border-radius: 0.875rem;
        padding: 1rem 1.15rem;
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
    }

    .zseo-serp-url {
        font-size: 0.75rem;
        color: var(--zseo-text-muted);
        word-break: break-all;
    }

    .zseo-serp-title {
        font-size: 1.05rem;
        font-weight: 600;
        line-height: 1.3;
        color: var(--zseo-link);
    }

    .zseo-serp-desc {
        font-size: 0.8rem;
        line-height: 1.5;
        color: var(--zseo-text-muted);
    }

    /* Checklist card (Post / CaseStudy / Course forms) */
    .zseo-checklist-card {
        background: var(--zseo-surface);
        border: 1px solid var(--zseo-border);
        border-radius: 0.875rem;
        padding: 1rem 1.15rem;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
    }

    .zseo-checklist-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .zseo-checklist-label {
        font-size: 0.78rem;
        font-weight: 700;
        color: var(--zseo-text);
    }

    .zseo-checklist-ul {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }

    .zseo-checklist-li {
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
        font-size: 0.76rem;
        line-height: 1.4;
        color: var(--zseo-text-muted);
    }

    .zseo-checklist-dot-ok {
        color: var(--zseo-ok-fg);
        font-weight: 700;
    }

    .zseo-checklist-dot-warn {
        color: var(--zseo-warn-fg);
        font-weight: 700;
    }

    /* Live writing metrics pills */
    .zseo-metrics-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .zseo-metric-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.28rem 0.75rem;
        border-radius: 9999px;
        border: 1px solid var(--zseo-border);
        background: var(--zseo-surface-soft);
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--zseo-text);
        font-variant-numeric: tabular-nums;
    }

    /* OG preview card */
    .zseo-og-card {
        max-width: 440px;
        border-radius: 0.875rem;
        border: 1px solid var(--zseo-border);
        overflow: hidden;
        background: var(--zseo-code-bg);
    }

    .zseo-og-img {
        display: block;
        width: 100%;
        height: auto;
    }

    .zseo-og-caption {
        padding: 0.55rem 0.8rem;
        font-size: 0.7rem;
        color: #cbd5e1;
        word-break: break-all;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
    }

    /* Code preview blocks (JSON-LD & robots.txt) */
    .zseo-code-block {
        margin: 0;
        max-height: 440px;
        overflow: auto;
        border-radius: 0.875rem;
        border: 1px solid var(--zseo-border);
        background: var(--zseo-code-bg);
        color: var(--zseo-code-fg);
        padding: 1rem 1.15rem;
        font-size: 0.75rem;
        line-height: 1.55;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        white-space: pre;
    }

    /* Link inspector & internal-link suggestions */
    .zseo-link-list {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        max-height: 300px;
        overflow-y: auto;
        padding-right: 0.2rem;
    }

    .zseo-link-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.55rem 0.75rem;
        border-radius: 0.65rem;
        border: 1px solid var(--zseo-border);
        background: var(--zseo-surface-soft);
    }

    .zseo-link-body {
        min-width: 0;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 0.12rem;
    }

    .zseo-link-anchor {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--zseo-text);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .zseo-link-url {
        font-size: 0.69rem;
        color: var(--zseo-text-muted);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .zseo-copy-btn {
        flex-shrink: 0;
        cursor: pointer;
        border: 1px solid var(--zseo-border-strong);
        background: var(--zseo-surface);
        color: var(--zseo-link);
        border-radius: 9999px;
        padding: 0.22rem 0.65rem;
        font-size: 0.69rem;
        font-weight: 600;
        white-space: nowrap;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .zseo-copy-btn:hover {
        background: var(--zseo-link-hover-bg);
        border-color: var(--zseo-link);
    }

    .zseo-muted-note {
        font-size: 0.76rem;
        color: var(--zseo-text-muted);
        margin: 0;
    }
</style>
