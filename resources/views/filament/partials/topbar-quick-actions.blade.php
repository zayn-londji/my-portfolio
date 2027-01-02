<div class="zl-topbar-quick" x-data="{ open: false }" @keydown.escape.window="open = false">
    <a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer" class="zl-topbar-site-link" title="Voir le site public" aria-label="Voir le site public">
        <svg class="zl-quick-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
            <polyline points="15 3 21 3 21 9" />
            <line x1="10" y1="14" x2="21" y2="3" />
        </svg>
        <span class="zl-topbar-site-label">Voir le site</span>
    </a>

    <div class="zl-quick-create" @click.outside="open = false">
        <button
            type="button"
            class="zl-quick-create-btn"
            @click="open = !open"
            :aria-expanded="open.toString()"
            aria-haspopup="menu"
            aria-label="Créer rapidement"
        >
            <svg class="zl-quick-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span class="zl-quick-create-label">Nouveau</span>
            <svg class="zl-quick-chevron" :class="{ 'is-open': open }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
            </svg>
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition:enter="zl-drop-enter"
            x-transition:enter-start="zl-drop-start"
            x-transition:enter-end="zl-drop-end"
            x-transition:leave="zl-drop-leave"
            x-transition:leave-start="zl-drop-end"
            x-transition:leave-end="zl-drop-start"
            class="zl-quick-menu"
            role="menu"
        >
            <p class="zl-quick-menu-title">Création rapide</p>

            <a href="{{ \App\Filament\Resources\Posts\PostResource::getUrl('create') }}" @click="open = false" class="zl-quick-menu-item" role="menuitem">
                <span class="zl-quick-menu-dot is-blue" aria-hidden="true"></span>
                <span class="zl-quick-menu-text">
                    <strong>Nouvel article</strong>
                    <span>Blog &amp; SEO studio</span>
                </span>
            </a>

            <a href="{{ \App\Filament\Resources\CaseStudies\CaseStudyResource::getUrl('create') }}" @click="open = false" class="zl-quick-menu-item" role="menuitem">
                <span class="zl-quick-menu-dot is-emerald" aria-hidden="true"></span>
                <span class="zl-quick-menu-text">
                    <strong>Nouvelle étude de cas</strong>
                    <span>Réalisation &amp; métriques</span>
                </span>
            </a>

            <a href="{{ \App\Filament\Resources\Courses\CourseResource::getUrl('create') }}" @click="open = false" class="zl-quick-menu-item" role="menuitem">
                <span class="zl-quick-menu-dot is-amber" aria-hidden="true"></span>
                <span class="zl-quick-menu-text">
                    <strong>Nouvelle formation</strong>
                    <span>Catalogue LMS &amp; tarifs</span>
                </span>
            </a>

            <a href="{{ \App\Filament\Resources\Redirects\RedirectResource::getUrl('create') }}" @click="open = false" class="zl-quick-menu-item" role="menuitem">
                <span class="zl-quick-menu-dot is-slate" aria-hidden="true"></span>
                <span class="zl-quick-menu-text">
                    <strong>Nouvelle redirection</strong>
                    <span>Règle 301 / 302 / 410</span>
                </span>
            </a>
        </div>
    </div>
</div>
