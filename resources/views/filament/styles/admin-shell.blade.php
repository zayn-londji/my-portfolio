<style>
    /* =====================================================================
     * ZAYN LONDJI — ADMIN DESIGN SYSTEM (Kora Editorial + Obsidian + #2563eb)
     * Compatible Filament 5.4 · Light & Dark · Desktop icon-rail & Mobile-first
     * ===================================================================== */
    :root {
        --zadmin-bg: #f5f5e9;
        --zadmin-surface: #ffffff;
        --zadmin-surface-soft: #f7f7ed;
        --zadmin-surface-elevated: rgba(255, 255, 255, 0.88);
        --zadmin-border: rgba(13, 17, 24, 0.08);
        --zadmin-border-strong: rgba(13, 17, 24, 0.14);
        --zadmin-ink: #0d1118;
        --zadmin-muted: #64748b;
        --zadmin-accent: #2563eb;
        --zadmin-accent-hover: #1d4ed8;
        --zadmin-accent-soft: rgba(37, 99, 235, 0.10);
        --zadmin-shadow-xs: 0 1px 2px rgba(13, 17, 24, 0.04);
        --zadmin-shadow-sm: 0 4px 16px rgba(13, 17, 24, 0.045);
        --zadmin-shadow-md: 0 14px 36px rgba(13, 17, 24, 0.10);

        /* Sidebar Obsidian (intentionnellement sombre en clair comme en sombre) */
        --zadmin-sb-bg: #0d1118;
        --zadmin-sb-surface: rgba(255, 255, 255, 0.055);
        --zadmin-sb-hover: rgba(255, 255, 255, 0.09);
        --zadmin-sb-border: rgba(255, 255, 255, 0.08);
        --zadmin-sb-text: rgba(248, 250, 252, 0.78);
        --zadmin-sb-text-strong: #ffffff;
        --zadmin-sb-muted: rgba(148, 163, 184, 0.78);
        --zadmin-sb-icon: rgba(148, 163, 184, 0.92);
    }

    .dark {
        --zadmin-bg: #090d14;
        --zadmin-surface: #121824;
        --zadmin-surface-soft: #171f2e;
        --zadmin-surface-elevated: rgba(13, 17, 24, 0.88);
        --zadmin-border: rgba(255, 255, 255, 0.08);
        --zadmin-border-strong: rgba(255, 255, 255, 0.16);
        --zadmin-ink: #f8fafc;
        --zadmin-muted: #94a3b8;
        --zadmin-accent-soft: rgba(59, 130, 246, 0.18);
        --zadmin-shadow-xs: 0 1px 2px rgba(0, 0, 0, 0.35);
        --zadmin-shadow-sm: 0 6px 20px rgba(0, 0, 0, 0.28);
        --zadmin-shadow-md: 0 18px 44px rgba(0, 0, 0, 0.45);
    }

    /* ---------- Global Canvas ---------- */
    .fi-body {
        background: var(--zadmin-bg) !important;
        color: var(--zadmin-ink);
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
    }

    .fi-main-ctn {
        min-width: 0;
        transition: opacity 180ms ease;
    }

    .fi-main {
        padding-block: 1.4rem 3.5rem;
    }

    /* ---------- Brand Logo (ZL. Admin) ---------- */
    .zl-brand-logo {
        display: inline-flex;
        align-items: center;
        gap: 0.6rem;
        line-height: 1;
        text-decoration: none;
        user-select: none;
    }

    .zl-brand-mark {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2.15rem;
        height: 2.15rem;
        padding-inline: 0.45rem;
        border-radius: 0.68rem;
        background: #0d1118;
        color: #ffffff;
        font-weight: 800;
        font-size: 0.92rem;
        letter-spacing: -0.04em;
        box-shadow: 0 2px 8px rgba(13, 17, 24, 0.16);
    }

    .zl-brand-dot {
        color: var(--zadmin-accent);
    }

    .zl-brand-text {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }

    .zl-brand-name {
        font-size: 0.92rem;
        font-weight: 800;
        letter-spacing: -0.03em;
        color: #0d1118;
        white-space: nowrap;
    }

    .zl-brand-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.16rem 0.48rem;
        border-radius: 9999px;
        background: var(--zadmin-accent-soft);
        color: var(--zadmin-accent);
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    /* Adapt logo in Dark Mode or inside the dark Sidebar Header (mobile drawer) */
    .dark .zl-brand-mark,
    .fi-sidebar-header .zl-brand-mark {
        background: rgba(255, 255, 255, 0.10);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #ffffff;
    }

    .dark .zl-brand-name,
    .fi-sidebar-header .zl-brand-name,
    .zl-brand-logo.is-dark .zl-brand-name {
        color: #f8fafc;
    }

    .dark .zl-brand-pill,
    .fi-sidebar-header .zl-brand-pill,
    .zl-brand-logo.is-dark .zl-brand-pill {
        background: rgba(37, 99, 235, 0.25);
        color: #93c5fd;
    }

    /* ---------- Topbar (Translucent, Crisp) ---------- */
    .fi-topbar-ctn {
        z-index: 35;
    }

    .fi-topbar {
        background: var(--zadmin-surface-elevated) !important;
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        border-bottom: 1px solid var(--zadmin-border);
        box-shadow: var(--zadmin-shadow-xs) !important;
        ring-width: 0 !important;
        --tw-ring-shadow: 0 0 #0000 !important;
        gap: 0.5rem;
    }

    .fi-topbar-collapse-sidebar-btn-ctn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: auto;
        margin-right: 0.25rem;
    }

    .fi-topbar-open-collapse-sidebar-btn,
    .fi-topbar-close-collapse-sidebar-btn,
    .fi-topbar-open-sidebar-btn,
    .fi-topbar-close-sidebar-btn {
        border-radius: 0.72rem !important;
        border: 1px solid var(--zadmin-border) !important;
        background: var(--zadmin-surface) !important;
        color: var(--zadmin-ink) !important;
        transition: background 150ms ease, border-color 150ms ease, color 150ms ease, transform 150ms ease !important;
    }

    .fi-topbar-open-collapse-sidebar-btn:hover,
    .fi-topbar-close-collapse-sidebar-btn:hover,
    .fi-topbar-open-sidebar-btn:hover,
    .fi-topbar-close-sidebar-btn:hover {
        border-color: rgba(37, 99, 235, 0.35) !important;
        background: var(--zadmin-accent-soft) !important;
        color: var(--zadmin-accent) !important;
    }

    .fi-topbar-end {
        gap: 0.5rem;
    }

    /* Global Search input polish */
    .fi-global-search-field .fi-input-wrp {
        border-radius: 9999px !important;
        background: var(--zadmin-surface-soft) !important;
        border: 1px solid var(--zadmin-border) !important;
    }

    /* ---------- Topbar Quick Actions ("Voir le site" + "+ Nouveau") ---------- */
    .zl-topbar-quick {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        margin-right: 0.15rem;
    }

    .zl-topbar-site-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        height: 2.25rem;
        padding-inline: 0.75rem;
        border-radius: 9999px;
        border: 1px solid var(--zadmin-border);
        background: var(--zadmin-surface);
        color: var(--zadmin-ink);
        font-size: 0.75rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: border-color 150ms ease, background 150ms ease, color 150ms ease;
    }

    .zl-topbar-site-link:hover {
        border-color: rgba(37, 99, 235, 0.35);
        background: var(--zadmin-accent-soft);
        color: var(--zadmin-accent);
    }

    .zl-quick-create {
        position: relative;
    }

    .zl-quick-create-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        height: 2.25rem;
        padding-inline: 0.85rem;
        border-radius: 9999px;
        border: none;
        background: var(--zadmin-accent);
        color: #ffffff;
        font-size: 0.75rem;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.28);
        transition: background 150ms ease, transform 150ms ease, box-shadow 150ms ease;
    }

    .zl-quick-create-btn:hover {
        background: var(--zadmin-accent-hover);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.36);
        transform: translateY(-1px);
    }

    .zl-quick-create-btn:active {
        transform: translateY(0);
    }

    .zl-quick-icon {
        width: 0.95rem;
        height: 0.95rem;
        flex-shrink: 0;
    }

    .zl-quick-chevron {
        width: 0.95rem;
        height: 0.95rem;
        opacity: 0.85;
        transition: transform 150ms ease;
    }

    .zl-quick-chevron.is-open {
        transform: rotate(180deg);
    }

    .zl-quick-menu {
        position: absolute;
        top: calc(100% + 0.55rem);
        right: 0;
        width: 15.5rem;
        padding: 0.45rem;
        border-radius: 1rem;
        border: 1px solid var(--zadmin-border-strong);
        background: var(--zadmin-surface);
        box-shadow: var(--zadmin-shadow-md);
        z-index: 60;
    }

    .zl-drop-enter { transition: opacity 140ms ease, transform 140ms cubic-bezier(0.22, 1, 0.36, 1); }
    .zl-drop-leave { transition: opacity 100ms ease, transform 100ms ease; }
    .zl-drop-start { opacity: 0; transform: translateY(-6px) scale(0.98); }
    .zl-drop-end { opacity: 1; transform: translateY(0) scale(1); }

    .zl-quick-menu-title {
        margin: 0;
        padding: 0.35rem 0.65rem 0.4rem;
        font-size: 0.64rem;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: var(--zadmin-muted);
    }

    .zl-quick-menu-item {
        display: flex;
        align-items: center;
        gap: 0.7rem;
        padding: 0.55rem 0.65rem;
        border-radius: 0.72rem;
        text-decoration: none;
        color: var(--zadmin-ink);
        transition: background 140ms ease;
    }

    .zl-quick-menu-item:hover {
        background: var(--zadmin-surface-soft);
    }

    .zl-quick-menu-dot {
        width: 0.55rem;
        height: 0.55rem;
        border-radius: 9999px;
        flex-shrink: 0;
    }

    .zl-quick-menu-dot.is-blue { background: #2563eb; box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.14); }
    .zl-quick-menu-dot.is-emerald { background: #10b981; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.14); }
    .zl-quick-menu-dot.is-amber { background: #f59e0b; box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.16); }
    .zl-quick-menu-dot.is-slate { background: #64748b; box-shadow: 0 0 0 4px rgba(100, 116, 139, 0.16); }

    .zl-quick-menu-text {
        display: flex;
        flex-direction: column;
        min-width: 0;
        line-height: 1.25;
    }

    .zl-quick-menu-text strong {
        font-size: 0.8rem;
        font-weight: 650;
        color: var(--zadmin-ink);
    }

    .zl-quick-menu-text span {
        font-size: 0.68rem;
        color: var(--zadmin-muted);
    }

    /* ---------- Sidebar Obsidian (Desktop Icon-Rail + Mobile Drawer) ---------- */
    .fi-sidebar {
        background: var(--zadmin-sb-bg) !important;
        border-right: 1px solid var(--zadmin-sb-border) !important;
        box-shadow: 4px 0 24px rgba(13, 17, 24, 0.08) !important;
        transition: width 220ms cubic-bezier(0.22, 1, 0.36, 1), transform 220ms cubic-bezier(0.22, 1, 0.36, 1) !important;
    }

    .fi-sidebar-close-overlay {
        background: rgba(9, 13, 20, 0.62) !important;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }

    /* Mobile Drawer Header matches dark sidebar instead of Filament's white default */
    .fi-body-has-topbar .fi-sidebar-header {
        background: var(--zadmin-sb-bg) !important;
        border-bottom: 1px solid var(--zadmin-sb-border);
        box-shadow: none !important;
        --tw-ring-shadow: 0 0 #0000 !important;
        padding-inline: 1.15rem !important;
    }

    .fi-sidebar-nav {
        padding: 1rem 0.75rem 1.25rem !important;
        gap: 1.1rem !important;
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.14) transparent;
    }

    .fi-sidebar-nav::-webkit-scrollbar {
        width: 5px;
    }

    .fi-sidebar-nav::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.14);
        border-radius: 9999px;
    }

    .fi-sidebar-nav-groups {
        margin-inline: 0 !important;
        gap: 1.15rem !important;
    }

    .fi-sidebar-group {
        gap: 0.25rem !important;
    }

    .fi-sidebar-group-btn {
        padding: 0.3rem 0.65rem !important;
        border-radius: 0.6rem;
        transition: background 150ms ease;
    }

    .fi-sidebar-group-btn:hover {
        background: rgba(255, 255, 255, 0.04);
    }

    .fi-sidebar-group-label {
        color: var(--zadmin-sb-muted) !important;
        font-size: 0.65rem !important;
        font-weight: 700 !important;
        letter-spacing: 0.11em !important;
        text-transform: uppercase !important;
    }

    .fi-sidebar-group-collapse-btn {
        color: var(--zadmin-sb-muted) !important;
    }

    .fi-sidebar-group-items {
        gap: 0.22rem !important;
    }

    .fi-sidebar-item-btn {
        min-height: 2.6rem;
        padding: 0.5rem 0.72rem !important;
        border-radius: 0.85rem !important;
        color: var(--zadmin-sb-text);
        transition: background 160ms ease, color 160ms ease, box-shadow 160ms ease, transform 160ms ease !important;
    }

    .fi-sidebar-item-btn > .fi-icon,
    .fi-sidebar-item-btn .fi-sidebar-item-icon {
        color: var(--zadmin-sb-icon) !important;
        transition: color 160ms ease !important;
    }

    .fi-sidebar-item-label {
        color: var(--zadmin-sb-text) !important;
        font-size: 0.84rem !important;
        font-weight: 550 !important;
        transition: color 160ms ease !important;
    }

    .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover,
    .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:focus-visible {
        background: var(--zadmin-sb-hover) !important;
    }

    .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
    .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover > .fi-icon {
        color: var(--zadmin-sb-text-strong) !important;
    }

    /* Active Navigation Pill */
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background: var(--zadmin-accent) !important;
        box-shadow: 0 6px 18px rgba(37, 99, 235, 0.34), inset 0 1px 0 rgba(255, 255, 255, 0.22);
    }

    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-icon,
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label {
        color: #ffffff !important;
        font-weight: 650 !important;
    }

    /* Sidebar badges on dark background */
    .fi-sidebar-item.fi-active .fi-badge {
        background: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
        --tw-ring-color: rgba(255, 255, 255, 0.25) !important;
    }

    /* Sidebar Footer Collapse Toggle */
    .zl-sidebar-footer-inner {
        display: none;
        padding: 0.7rem 0.75rem 0.9rem;
        border-top: 1px solid var(--zadmin-sb-border);
    }

    @media (min-width: 1024px) {
        .zl-sidebar-footer-inner {
            display: flex;
        }
    }

    .zl-sidebar-collapse-btn {
        display: inline-flex;
        align-items: center;
        justify-content: flex-start;
        gap: 0.65rem;
        width: 100%;
        min-height: 2.55rem;
        padding: 0 0.72rem;
        border-radius: 0.82rem;
        border: 1px solid var(--zadmin-sb-border);
        background: var(--zadmin-sb-surface);
        color: var(--zadmin-sb-text);
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 160ms ease, color 160ms ease, border-color 160ms ease;
    }

    .zl-sidebar-collapse-btn:hover {
        background: var(--zadmin-sb-hover);
        border-color: rgba(255, 255, 255, 0.16);
        color: #ffffff;
    }

    .zl-sidebar-collapse-icon {
        width: 1.15rem;
        height: 1.15rem;
        flex-shrink: 0;
        transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .zl-sidebar-collapse-icon.is-collapsed {
        transform: rotate(180deg);
    }

    .zl-sidebar-collapse-label {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* ---------- DESKTOP COLLAPSED ICON-ONLY RAIL ---------- */
    @media (min-width: 1024px) {
        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) {
            width: var(--collapsed-sidebar-width, 4.75rem) !important;
        }

        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-nav {
            padding: 0.9rem 0.5rem 1.1rem !important;
            overflow-x: hidden;
            scrollbar-gutter: auto;
        }

        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-nav-groups {
            gap: 0.55rem !important;
        }

        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group + .fi-sidebar-group {
            padding-top: 0.55rem;
            border-top: 1px solid var(--zadmin-sb-border);
        }

        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-items {
            align-items: center;
            gap: 0.32rem !important;
        }

        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item {
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item-btn {
            width: 2.75rem;
            height: 2.75rem;
            min-height: 2.75rem;
            padding: 0 !important;
            margin-inline: auto;
            justify-content: center !important;
            gap: 0 !important;
            border-radius: 0.85rem !important;
        }

        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item-btn > .fi-icon,
        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item-icon {
            width: 1.3rem !important;
            height: 1.3rem !important;
            margin: 0 !important;
        }

        /* Keep tooltip triggers aligned and clean */
        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-dropdown-trigger-btn {
            width: 2.75rem;
            height: 2.75rem;
            margin-inline: auto;
            border-radius: 0.85rem;
            color: var(--zadmin-sb-icon);
        }

        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-dropdown-trigger-btn:hover {
            background: var(--zadmin-sb-hover);
            color: #ffffff;
        }

        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .zl-sidebar-footer-inner {
            justify-content: center;
            padding-inline: 0.5rem;
        }

        .fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .zl-sidebar-collapse-btn {
            width: 2.75rem;
            height: 2.75rem;
            padding: 0;
            justify-content: center;
        }
    }

    /* ---------- Page Header ---------- */
    .fi-header-heading {
        font-size: clamp(1.45rem, 2.2vw, 1.9rem) !important;
        font-weight: 750 !important;
        letter-spacing: -0.035em !important;
        color: var(--zadmin-ink);
    }

    .fi-header-subheading {
        color: var(--zadmin-muted);
    }

    /* ---------- Sections, Cards & Widgets ---------- */
    .fi-section {
        overflow: clip;
        background: var(--zadmin-surface) !important;
        border: 1px solid var(--zadmin-border) !important;
        border-radius: 1.25rem !important;
        box-shadow: var(--zadmin-shadow-sm) !important;
        --tw-ring-shadow: 0 0 #0000 !important;
    }

    .fi-section-header {
        padding: 1.15rem 1.35rem;
        border-bottom: 1px solid var(--zadmin-border);
    }

    .fi-section-content {
        padding: 1.25rem 1.35rem 1.4rem;
    }

    .fi-wi-stats-overview-stat {
        background: var(--zadmin-surface) !important;
        border: 1px solid var(--zadmin-border) !important;
        border-radius: 1.25rem !important;
        box-shadow: var(--zadmin-shadow-sm) !important;
        --tw-ring-shadow: 0 0 #0000 !important;
        transition: transform 160ms ease, border-color 160ms ease, box-shadow 160ms ease;
    }

    .fi-wi-stats-overview-stat:hover {
        transform: translateY(-2px);
        border-color: rgba(37, 99, 235, 0.25) !important;
    }

    /* ---------- Tabs (Clean segmented look + horizontal scroll on mobile) ---------- */
    .fi-tabs {
        border-radius: 0.95rem !important;
        border: 1px solid var(--zadmin-border) !important;
        background: var(--zadmin-surface) !important;
        padding: 0.35rem !important;
        gap: 0.25rem !important;
        box-shadow: var(--zadmin-shadow-xs) !important;
        --tw-ring-shadow: 0 0 #0000 !important;
        overflow-x: auto !important;
        flex-wrap: nowrap !important;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
    }

    .fi-tabs::-webkit-scrollbar {
        display: none;
    }

    .fi-tabs-item {
        border-radius: 0.7rem !important;
        white-space: nowrap !important;
        flex-shrink: 0 !important;
        transition: background 150ms ease, color 150ms ease !important;
    }

    .fi-tabs-item.fi-active {
        background: var(--zadmin-accent) !important;
        color: #ffffff !important;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.25);
    }

    .fi-tabs-item.fi-active .fi-tabs-item-label,
    .fi-tabs-item.fi-active .fi-icon {
        color: #ffffff !important;
    }

    /* ---------- Forms & Inputs ---------- */
    .fi-fo-field-wrp-label {
        font-size: 0.79rem !important;
        font-weight: 600 !important;
        letter-spacing: -0.005em !important;
        text-transform: none !important;
    }

    .fi-input-wrp {
        border-radius: 0.8rem !important;
        box-shadow: var(--zadmin-shadow-xs) !important;
        transition: border-color 140ms ease, box-shadow 140ms ease !important;
    }

    .fi-input-wrp:focus-within {
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16) !important;
    }

    /* Sticky Form Actions Bar (great on long forms on PC & Mobile) */
    .fi-form-actions,
    .zseo-form-actions {
        position: sticky;
        bottom: 0.75rem;
        z-index: 20;
        padding: 0.75rem 1rem;
        border-radius: 1rem;
        border: 1px solid var(--zadmin-border);
        background: var(--zadmin-surface-elevated);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        box-shadow: var(--zadmin-shadow-md);
    }

    /* ---------- Tables ---------- */
    .fi-ta-ctn {
        overflow: clip;
        background: var(--zadmin-surface) !important;
        border: 1px solid var(--zadmin-border) !important;
        border-radius: 1.25rem !important;
        box-shadow: var(--zadmin-shadow-sm) !important;
        --tw-ring-shadow: 0 0 #0000 !important;
    }

    .fi-ta-header-cell {
        font-size: 0.7rem !important;
        font-weight: 700 !important;
        letter-spacing: 0.06em !important;
        text-transform: uppercase !important;
        color: var(--zadmin-muted) !important;
    }

    .fi-ta-row {
        transition: background 120ms ease;
    }

    /* ---------- Buttons & Modals ---------- */
    .fi-btn {
        border-radius: 9999px !important;
        font-weight: 650 !important;
        transition: transform 120ms ease, box-shadow 150ms ease, background 150ms ease !important;
    }

    .fi-btn:active {
        transform: scale(0.98);
    }

    .fi-modal-window {
        border-radius: 1.45rem !important;
        border: 1px solid var(--zadmin-border) !important;
        box-shadow: var(--zadmin-shadow-md) !important;
    }

    /* ---------- Login Page (/admin/login) ---------- */
    .fi-simple-layout {
        background: radial-gradient(circle at 80% 10%, rgba(37, 99, 235, 0.14), transparent 42%), var(--zadmin-bg) !important;
    }

    .fi-simple-main {
        border-radius: 1.75rem !important;
        border: 1px solid var(--zadmin-border) !important;
        background: var(--zadmin-surface) !important;
        box-shadow: var(--zadmin-shadow-md) !important;
        --tw-ring-shadow: 0 0 #0000 !important;
    }

    /* ---------- Mobile Ergonomics (< 768px) ---------- */
    @media (max-width: 767px) {
        .fi-main {
            padding-inline: 0.75rem !important;
            padding-block: 1rem 3rem !important;
        }

        .fi-section-header {
            padding: 0.95rem 1rem !important;
        }

        .fi-section-content {
            padding: 1rem 1rem 1.15rem !important;
        }

        .fi-topbar {
            padding-inline: 0.65rem !important;
        }

        .zl-topbar-site-label,
        .zl-quick-create-label,
        .zl-quick-chevron {
            display: none;
        }

        .zl-topbar-site-link,
        .zl-quick-create-btn {
            width: 2.35rem;
            height: 2.35rem;
            padding-inline: 0;
        }

        .fi-sidebar-item-btn {
            min-height: 2.9rem;
        }

        .fi-header-actions-ctn {
            flex-wrap: wrap;
        }

        .fi-form-actions,
        .zseo-form-actions {
            bottom: 0.5rem;
            padding: 0.65rem 0.75rem;
            border-radius: 0.85rem;
        }
    }

    /* ---------- Legal Compliance Page Styles (preserved & harmonized) ---------- */
    .zl-compliance-page { display: flex; flex-direction: column; gap: 1.25rem; }
    .zl-compliance-overview { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
    .zl-compliance-stat { min-width: 0; padding: 1.25rem 1.4rem; border: 1px solid var(--zadmin-border); border-radius: 1.25rem; background: var(--zadmin-surface); box-shadow: var(--zadmin-shadow-xs); }
    .zl-compliance-stat p { margin: 0; color: var(--zadmin-muted); font-size: .68rem; font-weight: 750; letter-spacing: .12em; text-transform: uppercase; }
    .zl-compliance-stat strong { display: block; margin-top: .45rem; color: var(--zadmin-ink); font-size: clamp(1.35rem, 2.2vw, 1.9rem); letter-spacing: -.035em; line-height: 1.15; }
    .zl-compliance-stat span { display: block; overflow: hidden; margin-top: .4rem; color: var(--zadmin-muted); font-size: .75rem; text-overflow: ellipsis; white-space: nowrap; }
    .zl-compliance-stat.is-warning strong { color: #9a6519; }
    .zl-compliance-callout { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.2rem; border: 1px solid #e9dfc7; border-radius: 1.2rem; background: #faf8f1; }
    .zl-compliance-callout strong { color: #785416; font-size: .85rem; }
    .zl-compliance-callout p { margin: .2rem 0 0; color: #665f50; font-size: .78rem; line-height: 1.5; }
    .zl-compliance-callout a { flex-shrink: 0; color: #1d4ed8; font-size: .78rem; font-weight: 700; text-decoration: underline; text-underline-offset: .2em; }
    .zl-compliance-form { display: flex; flex-direction: column; gap: 1rem; }
    .zl-compliance-actions { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.2rem; border: 1px solid var(--zadmin-border); border-radius: 1.2rem; background: var(--zadmin-surface); }
    .zl-compliance-actions > span { color: var(--zadmin-muted); font-size: .75rem; }
    .zl-compliance-tools { display: flex; flex-wrap: wrap; gap: .4rem; }
    .zl-compliance-chip { display: inline-flex; align-items: center; border: 1px solid rgba(37, 99, 235, .16); border-radius: 9999px; background: rgba(37, 99, 235, .06); padding: .35rem .7rem; color: #1d4ed8; font-size: .72rem; font-weight: 650; }
    .dark .zl-compliance-callout { border-color: rgba(225, 187, 113, .22); background: #252116; }
    .dark .zl-compliance-callout strong { color: #f6d58a; }
    .dark .zl-compliance-callout p { color: #d1c5a8; }
    .dark .zl-compliance-chip { border-color: rgba(96, 165, 250, .25); background: rgba(37, 99, 235, .14); color: #93c5fd; }
    @media (max-width: 900px) { .zl-compliance-overview { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 600px) {
        .zl-compliance-overview { gap: .65rem; }
        .zl-compliance-stat { padding: .9rem; border-radius: 1rem; }
        .zl-compliance-stat p { font-size: .58rem; }
        .zl-compliance-stat span { font-size: .67rem; }
        .zl-compliance-callout, .zl-compliance-actions { align-items: flex-start; flex-direction: column; }
        .zl-compliance-actions > * { width: 100%; }
    }
    @media (min-width: 1024px) {
        .fi-tabs {
            flex-wrap: wrap;
        }
    }

    /* ---------- Shared Tracking & Detail Panels (.ztrack-*) ---------- */
    .ztrack-stack {
        display: flex;
        flex-direction: column;
        gap: 1.1rem;
    }

    .ztrack-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(155px, 1fr));
        gap: 0.85rem;
    }

    .ztrack-kpi-card {
        min-width: 0;
        padding: 1.05rem 1.15rem;
        border: 1px solid var(--zadmin-border);
        border-radius: 1.1rem;
        background: var(--zadmin-surface);
        box-shadow: var(--zadmin-shadow-xs);
    }

    .ztrack-kpi-label {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--zadmin-muted);
    }

    .ztrack-kpi-value {
        margin-top: 0.45rem;
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.1;
        letter-spacing: -0.03em;
        color: var(--zadmin-ink);
    }

    .ztrack-kpi-value--sm {
        font-size: 0.96rem;
        font-weight: 700;
        line-height: 1.35;
        letter-spacing: -0.01em;
    }

    .ztrack-kpi-value--blue { color: #2563eb; }
    .ztrack-kpi-value--green { color: #059669; }
    .dark .ztrack-kpi-value--blue { color: #60a5fa; }
    .dark .ztrack-kpi-value--green { color: #34d399; }

    .ztrack-kpi-sub {
        margin-top: 0.3rem;
        font-size: 0.73rem;
        color: var(--zadmin-muted);
    }

    .ztrack-panel {
        padding: 1.25rem 1.35rem;
        border: 1px solid var(--zadmin-border);
        border-radius: 1.15rem;
        background: var(--zadmin-surface);
        box-shadow: var(--zadmin-shadow-xs);
    }

    .ztrack-panel-title {
        margin: 0 0 0.95rem 0;
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--zadmin-muted);
    }

    .ztrack-meta-title {
        font-size: 1rem;
        font-weight: 750;
        color: var(--zadmin-ink);
        margin-bottom: 0.35rem;
    }

    .ztrack-meta-line {
        font-size: 0.85rem;
        color: var(--zadmin-muted);
        line-height: 1.5;
    }

    .ztrack-meta-line strong {
        color: var(--zadmin-ink);
    }

    .ztrack-empty {
        margin: 0;
        font-size: 0.82rem;
        color: var(--zadmin-muted);
    }

    .ztrack-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .ztrack-card {
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        padding: 0.95rem 1.05rem;
        border: 1px solid var(--zadmin-border);
        border-radius: 0.9rem;
        background: var(--zadmin-surface-soft);
    }

    .ztrack-card-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .ztrack-card-name {
        font-size: 0.86rem;
        font-weight: 700;
        color: var(--zadmin-ink);
    }

    .ztrack-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        padding: 0.8rem 0.95rem;
        border: 1px solid var(--zadmin-border);
        border-radius: 0.85rem;
        background: var(--zadmin-surface-soft);
    }

    .ztrack-row-main {
        min-width: 0;
        flex: 1 1 260px;
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
    }

    .ztrack-row-title {
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--zadmin-ink);
        word-break: break-word;
    }

    .ztrack-row-meta {
        font-size: 0.73rem;
        color: var(--zadmin-muted);
        word-break: break-word;
    }

    .ztrack-row-time {
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--zadmin-muted);
        white-space: nowrap;
    }

    .ztrack-answer {
        padding: 0.6rem 0.8rem;
        border: 1px solid var(--zadmin-border);
        border-radius: 0.7rem;
        background: var(--zadmin-surface);
        font-size: 0.78rem;
    }

    .ztrack-answer-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        font-weight: 600;
        color: var(--zadmin-ink);
    }

    .ztrack-answer-note {
        margin: 0.3rem 0 0;
        font-size: 0.76rem;
        color: var(--zadmin-muted);
    }

    .ztrack-note-box {
        padding: 0.65rem 0.85rem;
        border-radius: 0.75rem;
        border: 1px solid rgba(37, 99, 235, 0.22);
        background: rgba(37, 99, 235, 0.08);
        font-size: 0.78rem;
        color: var(--zadmin-ink);
        line-height: 1.45;
    }

    .dark .ztrack-note-box {
        border-color: rgba(96, 165, 250, 0.28);
        background: rgba(37, 99, 235, 0.16);
    }

    .ztrack-url-box {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.65rem;
    }

    .ztrack-code {
        display: inline-block;
        max-width: 100%;
        padding: 0.42rem 0.7rem;
        border-radius: 0.6rem;
        border: 1px solid var(--zadmin-border);
        background: var(--zadmin-surface-soft);
        color: var(--zadmin-ink);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.75rem;
        word-break: break-all;
    }

    .ztrack-url-link {
        font-size: 0.78rem;
        font-weight: 700;
        color: #2563eb;
        text-decoration: none;
    }

    .ztrack-url-link:hover {
        text-decoration: underline;
    }

    .dark .ztrack-url-link {
        color: #60a5fa;
    }

    .ztrack-badge {
        display: inline-flex;
        align-items: center;
        width: fit-content;
        padding: 0.2rem 0.62rem;
        border-radius: 9999px;
        font-size: 0.69rem;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
        border: 1px solid transparent;
    }

    .ztrack-badge--blue   { background: rgba(37, 99, 235, 0.12); color: #1d4ed8; border-color: rgba(37, 99, 235, 0.22); }
    .ztrack-badge--green  { background: rgba(16, 185, 129, 0.14); color: #047857; border-color: rgba(16, 185, 129, 0.26); }
    .ztrack-badge--amber  { background: rgba(245, 158, 11, 0.14); color: #b45309; border-color: rgba(245, 158, 11, 0.28); }
    .ztrack-badge--rose   { background: rgba(244, 63, 94, 0.13); color: #be123c; border-color: rgba(244, 63, 94, 0.25); }
    .ztrack-badge--indigo { background: rgba(99, 102, 241, 0.14); color: #4338ca; border-color: rgba(99, 102, 241, 0.26); }
    .ztrack-badge--slate  { background: rgba(100, 116, 139, 0.14); color: #334155; border-color: rgba(100, 116, 139, 0.24); }

    .dark .ztrack-badge--blue   { background: rgba(59, 130, 246, 0.18); color: #93c5fd; border-color: rgba(59, 130, 246, 0.30); }
    .dark .ztrack-badge--green  { background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border-color: rgba(16, 185, 129, 0.30); }
    .dark .ztrack-badge--amber  { background: rgba(245, 158, 11, 0.18); color: #fcd34d; border-color: rgba(245, 158, 11, 0.30); }
    .dark .ztrack-badge--rose   { background: rgba(244, 63, 94, 0.18); color: #fda4af; border-color: rgba(244, 63, 94, 0.30); }
    .dark .ztrack-badge--indigo { background: rgba(99, 102, 241, 0.20); color: #a5b4fc; border-color: rgba(99, 102, 241, 0.32); }
    .dark .ztrack-badge--slate  { background: rgba(148, 163, 184, 0.16); color: #cbd5e1; border-color: rgba(148, 163, 184, 0.24); }

    .ztrack-path {
        margin-left: 0.35rem;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.72rem;
        font-weight: 400;
        color: var(--zadmin-muted);
        word-break: break-all;
    }

    @media (max-width: 640px) {
        .ztrack-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ztrack-panel { padding: 1rem; }
        .ztrack-kpi-card { padding: 0.85rem 0.95rem; }
        .ztrack-kpi-value { font-size: 1.4rem; }
    }

    /* ---------- Media Library (.zmedia-*) ---------- */
    .zmedia-page { display: flex; flex-direction: column; gap: 1.1rem; }
    .zmedia-upload-form { display: flex; flex-direction: column; gap: 0.9rem; }
    .zmedia-upload-row { display: flex; flex-wrap: wrap; gap: 0.85rem; }
    .zmedia-field { display: flex; flex-direction: column; gap: 0.35rem; min-width: 220px; }
    .zmedia-field--grow { flex: 1 1 320px; }
    .zmedia-label { font-size: 0.72rem; font-weight: 700; color: var(--zadmin-muted); }
    .zmedia-file-input { width: 100%; padding: 0.55rem 0.7rem; border: 1px dashed var(--zadmin-border-strong); border-radius: 0.75rem; background: var(--zadmin-surface-soft); color: var(--zadmin-ink); font-size: 0.8rem; }
    .zmedia-error { margin: 0; font-size: 0.75rem; font-weight: 600; color: #e11d48; }
    .zmedia-upload-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; }
    .zmedia-btn-group { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .zmedia-muted { font-size: 0.76rem; color: var(--zadmin-muted); }

    .zmedia-toolbar { display: flex; flex-direction: column; gap: 0.85rem; }
    .zmedia-type-pills { display: flex; flex-wrap: wrap; gap: 0.4rem; }
    .zmedia-pill { padding: 0.42rem 0.85rem; border-radius: 9999px; border: 1px solid var(--zadmin-border); background: var(--zadmin-surface-soft); color: var(--zadmin-ink); font-size: 0.76rem; font-weight: 650; cursor: pointer; transition: all 140ms ease; }
    .zmedia-pill:hover { border-color: rgba(37, 99, 235, 0.45); }
    .zmedia-pill.is-active { background: #2563eb; border-color: #2563eb; color: #ffffff; }

    .zmedia-controls { display: flex; flex-wrap: wrap; align-items: center; gap: 0.6rem; }
    .zmedia-input, .zmedia-select { padding: 0.52rem 0.75rem; border-radius: 0.7rem; border: 1px solid var(--zadmin-border); background: var(--zadmin-surface-soft); color: var(--zadmin-ink); font-size: 0.8rem; min-height: 2.35rem; }
    .zmedia-input { flex: 1 1 200px; min-width: 170px; }
    .zmedia-select { cursor: pointer; }
    .zmedia-view-toggle { display: inline-flex; border: 1px solid var(--zadmin-border); border-radius: 0.7rem; overflow: hidden; }
    .zmedia-view-btn { padding: 0.48rem 0.75rem; background: var(--zadmin-surface-soft); color: var(--zadmin-muted); font-size: 0.75rem; font-weight: 700; border: 0; cursor: pointer; }
    .zmedia-view-btn.is-active { background: var(--zadmin-ink); color: var(--zadmin-surface); }

    .zmedia-btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem; padding: 0.52rem 0.95rem; border-radius: 0.72rem; font-size: 0.78rem; font-weight: 700; border: 1px solid transparent; cursor: pointer; text-decoration: none; transition: all 140ms ease; }
    .zmedia-btn--sm { padding: 0.38rem 0.72rem; font-size: 0.73rem; }
    .zmedia-btn--primary { background: #2563eb; color: #ffffff; }
    .zmedia-btn--primary:hover { background: #1d4ed8; }
    .zmedia-btn--ghost { background: var(--zadmin-surface-soft); color: var(--zadmin-ink); border-color: var(--zadmin-border); }
    .zmedia-btn--ghost:hover { border-color: var(--zadmin-border-strong); }
    .zmedia-btn--danger { background: rgba(244, 63, 94, 0.14); color: #be123c; border-color: rgba(244, 63, 94, 0.28); }
    .dark .zmedia-btn--danger { color: #fda4af; }

    .zmedia-checker {
        background-image: linear-gradient(45deg, rgba(148,163,184,0.14) 25%, transparent 25%),
                          linear-gradient(-45deg, rgba(148,163,184,0.14) 25%, transparent 25%),
                          linear-gradient(45deg, transparent 75%, rgba(148,163,184,0.14) 75%),
                          linear-gradient(-45deg, transparent 75%, rgba(148,163,184,0.14) 75%);
        background-size: 16px 16px;
        background-position: 0 0, 0 8px, 8px -8px, -8px 0;
        background-color: var(--zadmin-surface-soft);
    }

    .zmedia-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(175px, 1fr)); gap: 0.85rem; }
    .zmedia-card { display: flex; flex-direction: column; overflow: hidden; padding: 0; border-radius: 1rem; border: 1px solid var(--zadmin-border); background: var(--zadmin-surface); text-align: left; cursor: pointer; box-shadow: var(--zadmin-shadow-xs); transition: transform 140ms ease, border-color 140ms ease, box-shadow 140ms ease; }
    .zmedia-card:hover { transform: translateY(-2px); border-color: rgba(37, 99, 235, 0.45); box-shadow: var(--zadmin-shadow-sm); }
    .zmedia-card.is-selected { border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.25); }
    .zmedia-thumb { position: relative; aspect-ratio: 4 / 3; width: 100%; display: flex; align-items: center; justify-content: center; overflow: hidden; }
    .zmedia-thumb img, .zmedia-thumb video { width: 100%; height: 100%; object-fit: cover; }
    .zmedia-source-chip { position: absolute; top: 0.45rem; left: 0.45rem; padding: 0.14rem 0.46rem; border-radius: 9999px; font-size: 0.62rem; font-weight: 700; background: rgba(13, 17, 24, 0.78); color: #ffffff; }
    .zmedia-source-chip.is-upload { background: rgba(37, 99, 235, 0.90); }
    .zmedia-type-chip { position: absolute; bottom: 0.45rem; right: 0.45rem; padding: 0.14rem 0.44rem; border-radius: 0.35rem; font-size: 0.6rem; font-weight: 800; background: rgba(13, 17, 24, 0.85); color: #93c5fd; }
    .zmedia-doc-badge { display: flex; flex-direction: column; align-items: center; gap: 0.3rem; color: #2563eb; font-size: 0.72rem; font-weight: 800; }
    .zmedia-doc-badge svg { width: 2.1rem; height: 2.1rem; }
    .zmedia-doc-badge--pdf { color: #e11d48; }
    .zmedia-card-body { padding: 0.65rem 0.75rem; min-width: 0; }
    .zmedia-name { font-size: 0.77rem; font-weight: 650; color: var(--zadmin-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .zmedia-meta { margin-top: 0.15rem; font-size: 0.68rem; color: var(--zadmin-muted); }

    .zmedia-empty { display: flex; flex-direction: column; align-items: center; gap: 0.8rem; padding: 2.5rem 1rem; text-align: center; }

    .zmedia-table-wrap { overflow-x: auto; padding: 0; }
    .zmedia-table { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
    .zmedia-table th { text-align: left; padding: 0.75rem 1rem; font-size: 0.68rem; font-weight: 750; letter-spacing: 0.08em; text-transform: uppercase; color: var(--zadmin-muted); border-bottom: 1px solid var(--zadmin-border); }
    .zmedia-table td { padding: 0.7rem 1rem; border-bottom: 1px solid var(--zadmin-border); vertical-align: middle; }
    .zmedia-table tr:last-child td { border-bottom: 0; }
    .zmedia-list-file { display: flex; align-items: center; gap: 0.7rem; min-width: 220px; }
    .zmedia-list-thumb { width: 2.75rem; height: 2.75rem; border-radius: 0.55rem; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 0.62rem; font-weight: 800; color: var(--zadmin-muted); border: 1px solid var(--zadmin-border); }
    .zmedia-list-thumb img { width: 100%; height: 100%; object-fit: cover; }

    .zmedia-modal-backdrop { position: fixed; inset: 0; z-index: 80; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(9, 13, 20, 0.72); backdrop-filter: blur(4px); }
    .zmedia-modal { width: 100%; max-width: 980px; max-height: 90vh; display: flex; flex-direction: column; border-radius: 1.25rem; border: 1px solid var(--zadmin-border-strong); background: var(--zadmin-surface); box-shadow: 0 24px 64px rgba(0, 0, 0, 0.35); overflow: hidden; }
    .zmedia-modal-head { display: flex; align-items: center; justify-content: space-between; padding: 0.95rem 1.25rem; border-bottom: 1px solid var(--zadmin-border); }
    .zmedia-modal-head h3 { margin: 0; font-size: 0.95rem; font-weight: 750; color: var(--zadmin-ink); }
    .zmedia-close-btn { width: 2rem; height: 2rem; border-radius: 9999px; border: 1px solid var(--zadmin-border); background: var(--zadmin-surface-soft); color: var(--zadmin-ink); cursor: pointer; font-weight: 700; }
    .zmedia-modal-body { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); overflow-y: auto; }
    .zmedia-modal-preview { min-height: 280px; max-height: 70vh; display: flex; align-items: center; justify-content: center; padding: 1.25rem; border-right: 1px solid var(--zadmin-border); }
    .zmedia-modal-preview img, .zmedia-modal-preview video { max-width: 100%; max-height: 62vh; border-radius: 0.75rem; object-fit: contain; }
    .zmedia-modal-preview iframe { width: 100%; height: 62vh; border: 0; border-radius: 0.75rem; background: #ffffff; }
    .zmedia-modal-meta { padding: 1.25rem; display: flex; flex-direction: column; gap: 0.95rem; }
    .zmedia-meta-title { font-size: 0.92rem; font-weight: 750; color: var(--zadmin-ink); word-break: break-word; }
    .zmedia-dl { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.65rem; margin: 0; padding: 0.85rem; border-radius: 0.85rem; background: var(--zadmin-surface-soft); border: 1px solid var(--zadmin-border); }
    .zmedia-dl dt { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--zadmin-muted); }
    .zmedia-dl dd { margin: 0.15rem 0 0; font-size: 0.78rem; font-weight: 600; color: var(--zadmin-ink); word-break: break-word; }
    .zmedia-copy-group { display: flex; flex-direction: column; gap: 0.3rem; }
    .zmedia-copy-row { display: flex; align-items: center; gap: 0.45rem; }
    .zmedia-copy-row .zmedia-input { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.72rem; }
    .zmedia-modal-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 0.35rem; }

    @media (max-width: 820px) {
        .zmedia-modal-body { grid-template-columns: 1fr; }
        .zmedia-modal-preview { border-right: 0; border-bottom: 1px solid var(--zadmin-border); min-height: 220px; }
        .zmedia-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    /* ---------- Media Library Picker Modal (.zpicker-*) ---------- */
    .zpicker { display: flex; flex-direction: column; gap: 0.85rem; }
    .zpicker-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 0.55rem; }
    .zpicker-input, .zpicker-select {
        padding: 0.52rem 0.78rem;
        border-radius: 0.75rem;
        border: 1px solid var(--zadmin-border-strong);
        background: var(--zadmin-surface-soft);
        color: var(--zadmin-ink);
        font-size: 0.8rem;
        min-height: 2.4rem;
        outline: none;
        transition: border-color 140ms ease, box-shadow 140ms ease;
    }
    .zpicker-input:focus, .zpicker-select:focus {
        border-color: var(--zadmin-accent);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
    }
    .zpicker-input { flex: 1 1 220px; min-width: 180px; }
    .zpicker-status-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; font-size: 0.76rem; }
    .zpicker-count { color: var(--zadmin-muted); font-weight: 600; }
    .zpicker-link { color: var(--zadmin-accent); font-weight: 700; text-decoration: none; }
    .zpicker-link:hover { text-decoration: underline; }
    .zpicker-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 0.75rem;
        max-height: 48vh;
        overflow-y: auto;
        padding: 0.25rem;
        border-radius: 0.9rem;
        border: 1px solid var(--zadmin-border);
        background: var(--zadmin-surface-soft);
    }
    .zpicker-card {
        display: flex;
        flex-direction: column;
        padding: 0;
        border-radius: 0.8rem;
        border: 2px solid transparent;
        background: var(--zadmin-surface);
        overflow: hidden;
        cursor: pointer;
        text-align: left;
        box-shadow: var(--zadmin-shadow-xs);
        transition: transform 140ms ease, border-color 140ms ease, box-shadow 140ms ease;
    }
    .zpicker-card:hover { transform: translateY(-1px); border-color: rgba(37, 99, 235, 0.45); box-shadow: var(--zadmin-shadow-sm); }
    .zpicker-card.is-selected { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2); }
    .zpicker-thumb {
        position: relative;
        aspect-ratio: 4 / 3;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        background-color: #ffffff;
        background-image: linear-gradient(45deg, #f1f5f9 25%, transparent 25%),
                          linear-gradient(-45deg, #f1f5f9 25%, transparent 25%),
                          linear-gradient(45deg, transparent 75%, #f1f5f9 75%),
                          linear-gradient(-45deg, transparent 75%, #f1f5f9 75%);
        background-size: 14px 14px;
        background-position: 0 0, 0 7px, 7px -7px, -7px 0;
    }
    .dark .zpicker-thumb {
        background-color: #0f172a;
        background-image: linear-gradient(45deg, #1e293b 25%, transparent 25%),
                          linear-gradient(-45deg, #1e293b 25%, transparent 25%),
                          linear-gradient(45deg, transparent 75%, #1e293b 75%),
                          linear-gradient(-45deg, transparent 75%, #1e293b 75%);
    }
    .zpicker-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .zpicker-source-chip { position: absolute; top: 0.4rem; left: 0.4rem; padding: 0.12rem 0.42rem; border-radius: 9999px; font-size: 0.58rem; font-weight: 700; background: rgba(13, 17, 24, 0.78); color: #ffffff; }
    .zpicker-source-chip.is-upload { background: rgba(37, 99, 235, 0.92); }
    .zpicker-type-chip { position: absolute; bottom: 0.4rem; right: 0.4rem; padding: 0.12rem 0.38rem; border-radius: 0.35rem; font-size: 0.56rem; font-weight: 800; background: rgba(13, 17, 24, 0.84); color: #93c5fd; }
    .zpicker-check { position: absolute; top: 0.4rem; right: 0.4rem; width: 1.45rem; height: 1.45rem; border-radius: 9999px; background: #2563eb; color: #ffffff; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(37, 99, 235, 0.45); }
    .zpicker-check svg { width: 0.9rem; height: 0.9rem; }
    .zpicker-card-body { padding: 0.55rem 0.65rem; min-width: 0; }
    .zpicker-name { font-size: 0.74rem; font-weight: 650; color: var(--zadmin-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .zpicker-meta { margin-top: 0.12rem; font-size: 0.65rem; color: var(--zadmin-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .zpicker-empty { display: flex; flex-direction: column; align-items: center; gap: 0.65rem; padding: 2rem 1rem; border-radius: 0.9rem; border: 1px dashed var(--zadmin-border-strong); background: var(--zadmin-surface-soft); color: var(--zadmin-muted); font-size: 0.82rem; text-align: center; }
    .zpicker-selected-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.65rem 0.85rem; border-radius: 0.85rem; border: 1px solid rgba(37, 99, 235, 0.3); background: var(--zadmin-accent-soft); }
    .zpicker-selected-info { display: flex; align-items: center; gap: 0.7rem; min-width: 0; flex: 1 1 260px; }
    .zpicker-selected-thumb { width: 3rem; height: 2.35rem; border-radius: 0.45rem; overflow: hidden; border: 1px solid var(--zadmin-border); background: #ffffff; flex-shrink: 0; }
    .zpicker-selected-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .zpicker-selected-text { display: flex; flex-direction: column; min-width: 0; }
    .zpicker-selected-text strong { font-size: 0.78rem; font-weight: 700; color: var(--zadmin-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .zpicker-selected-text span { font-size: 0.67rem; color: var(--zadmin-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .zpicker-clear-btn { padding: 0.42rem 0.8rem; border-radius: 9999px; border: 1px solid var(--zadmin-border-strong); background: var(--zadmin-surface); color: var(--zadmin-ink); font-size: 0.74rem; font-weight: 650; cursor: pointer; transition: all 140ms ease; }
    .zpicker-clear-btn:hover { border-color: #2563eb; color: #2563eb; }

    @media (max-width: 640px) {
        .zpicker-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); max-height: 42vh; }
    }
</style>
