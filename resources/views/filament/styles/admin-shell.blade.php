<style>
    .fi-body { background: #f7f7ed; }
    .fi-sidebar, .fi-topbar { background: #fff; border-color: rgba(13, 17, 24, .08); }
    .fi-sidebar { box-shadow: 1px 0 0 rgba(13, 17, 24, .035); }
    .fi-sidebar-nav { padding: 1rem .8rem 1.5rem; }
    .fi-sidebar-group-label { padding-inline: .7rem; color: #7d8781; font-size: .67rem; font-weight: 700; letter-spacing: .11em; text-transform: uppercase; }
    .fi-sidebar-item-button { min-height: 2.7rem; border-radius: .85rem; transition: background .18s ease, color .18s ease, transform .18s ease; }
    .fi-sidebar-item-button:hover { transform: translateX(2px); }
    .fi-main { padding-block: 1.25rem 3rem; }
    .fi-header-heading { letter-spacing: -.035em; }
    .fi-section { overflow: clip; border: 1px solid rgba(13, 17, 24, .075); border-radius: 1.35rem; box-shadow: 0 2px 8px rgba(13, 17, 24, .025); }
    .fi-section-header { padding: 1.2rem 1.35rem; }
    .fi-section-content { padding: 1.25rem 1.35rem 1.4rem; }
    .fi-input-wrp { border-radius: .85rem; box-shadow: 0 1px 2px rgba(13, 17, 24, .025); }
    .fi-fo-field-wrp-label { font-size: .7rem; font-weight: 700; letter-spacing: .055em; text-transform: uppercase; }
    .fi-ta-ctn { overflow: clip; border-radius: 1.2rem; border-color: rgba(13, 17, 24, .075); box-shadow: 0 2px 8px rgba(13, 17, 24, .025); }
    .fi-ta-header-cell { font-size: .68rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; }
    .fi-btn { border-radius: 9999px; font-weight: 650; }
    .fi-modal-window { border-radius: 1.35rem; }

    .zl-compliance-page { display: flex; flex-direction: column; gap: 1.25rem; }
    .zl-compliance-overview { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
    .zl-compliance-stat { min-width: 0; padding: 1.25rem 1.4rem; border: 1px solid rgba(13, 17, 24, .08); border-radius: 1.5rem; background: white; }
    .zl-compliance-stat p { margin: 0; color: #737373; font-size: .68rem; font-weight: 750; letter-spacing: .12em; text-transform: uppercase; }
    .zl-compliance-stat strong { display: block; margin-top: .45rem; color: #0d1118; font-size: clamp(1.35rem, 2.2vw, 1.9rem); letter-spacing: -.035em; line-height: 1.15; }
    .zl-compliance-stat span { display: block; overflow: hidden; margin-top: .4rem; color: #737373; font-size: .75rem; text-overflow: ellipsis; white-space: nowrap; }
    .zl-compliance-stat.is-warning strong { color: #9a6519; }
    .zl-compliance-callout { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.2rem; border: 1px solid #e9dfc7; border-radius: 1.2rem; background: #faf8f1; }
    .zl-compliance-callout strong { color: #785416; font-size: .85rem; }
    .zl-compliance-callout p { margin: .2rem 0 0; color: #665f50; font-size: .78rem; line-height: 1.5; }
    .zl-compliance-callout a { flex-shrink: 0; color: #1d4ed8; font-size: .78rem; font-weight: 700; text-decoration: underline; text-underline-offset: .2em; }
    .zl-compliance-form { display: flex; flex-direction: column; gap: 1rem; }
    .zl-compliance-actions { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.2rem; border: 1px solid rgba(13, 17, 24, .08); border-radius: 1.2rem; background: #fff; }
    .zl-compliance-actions > span { color: #737373; font-size: .75rem; }
    .zl-compliance-tools { display: flex; flex-wrap: wrap; gap: .4rem; }
    .zl-compliance-chip { display: inline-flex; align-items: center; border: 1px solid rgba(37, 99, 235, .16); border-radius: 9999px; background: rgba(37, 99, 235, .045); padding: .35rem .7rem; color: #1d4ed8; font-size: .72rem; font-weight: 650; }
    .dark .fi-body { background: #0d1118; }
    .dark .fi-sidebar, .dark .fi-topbar { background: #121820; border-color: rgba(255, 255, 255, .08); }
    .dark .fi-section, .dark .zl-compliance-stat, .dark .zl-compliance-actions { border-color: rgba(255, 255, 255, .09); background: #171c24; }
    .dark .zl-compliance-stat strong { color: #e5f1e9; }
    .dark .zl-compliance-stat p, .dark .zl-compliance-stat span, .dark .zl-compliance-actions > span { color: #a6b7ac; }
    .dark .zl-compliance-callout { border-color: rgba(225, 187, 113, .2); background: #252116; }
    .dark .zl-compliance-callout p { color: #d1c5a8; }
    .dark .zl-compliance-chip { border-color: rgba(96, 165, 250, .25); background: rgba(37, 99, 235, .12); color: #93c5fd; }
    @media (max-width: 900px) { .zl-compliance-overview { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 600px) {
        .zl-compliance-overview { gap: .65rem; }
        .zl-compliance-stat { padding: .9rem; border-radius: 1rem; }
        .zl-compliance-stat p { font-size: .58rem; }
        .zl-compliance-stat span { font-size: .67rem; }
        .zl-compliance-callout, .zl-compliance-actions { align-items: flex-start; flex-direction: column; }
        .zl-compliance-actions > * { width: 100%; }
    }
</style>
