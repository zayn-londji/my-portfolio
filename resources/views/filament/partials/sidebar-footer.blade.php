<div class="zl-sidebar-footer-inner">
    <button
        type="button"
        x-data="{}"
        x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()"
        x-bind:aria-label="$store.sidebar.isOpen ? 'Réduire le menu latéral' : 'Déplier le menu latéral'"
        x-bind:title="$store.sidebar.isOpen ? 'Réduire le menu' : 'Déplier le menu'"
        class="zl-sidebar-collapse-btn"
    >
        <svg
            class="zl-sidebar-collapse-icon"
            x-bind:class="{ 'is-collapsed': ! $store.sidebar.isOpen }"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <rect width="18" height="18" x="3" y="3" rx="3" />
            <path d="M9 3v18" />
            <path d="m16 15-3-3 3-3" />
        </svg>
        <span class="zl-sidebar-collapse-label" x-show="$store.sidebar.isOpen">Réduire le menu</span>
    </button>
</div>
