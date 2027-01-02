<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    @php
        $pickerItems = $items ?? [];
        $pickerFolders = $folders ?? [];
        $allowSvg = (bool) ($includeSvg ?? false);
        $libraryUrl = (string) ($mediaLibraryUrl ?? '');
    @endphp

    <div
        class="zpicker"
        x-data="{
            selectedId: $wire.$entangle('{{ $getStatePath() }}'),
            items: @js($pickerItems),
            search: '',
            source: 'all',
            type: 'all',
            folder: 'all',
            get filteredItems() {
                const term = this.search.trim().toLowerCase();
                return this.items.filter((item) => {
                    if (this.source !== 'all' && item.source !== this.source) return false;
                    if (this.type !== 'all' && item.type !== this.type) return false;
                    if (this.folder !== 'all' && item.folder !== this.folder) return false;
                    if (term !== '') {
                        const haystack = (item.name + ' ' + item.folder + ' ' + item.extension).toLowerCase();
                        if (! haystack.includes(term)) return false;
                    }
                    return true;
                });
            },
            get selectedItem() {
                if (! this.selectedId) return null;
                return this.items.find((item) => item.id === this.selectedId) || null;
            },
            select(item) {
                this.selectedId = this.selectedId === item.id ? null : item.id;
            },
            clearSelection() {
                this.selectedId = null;
            }
        }"
    >
        {{-- Filter Bar --}}
        <div class="zpicker-toolbar">
            <input
                type="search"
                x-model="search"
                placeholder="Rechercher une image, un dossier ou format…"
                class="zpicker-input"
            >

            <select x-model="source" class="zpicker-select" aria-label="Filtrer par source">
                <option value="all">Toutes sources</option>
                <option value="storage">Uploads</option>
                <option value="public_assets">Assets site</option>
            </select>

            @if ($allowSvg)
                <select x-model="type" class="zpicker-select" aria-label="Filtrer par type">
                    <option value="all">Images &amp; SVG</option>
                    <option value="image">Images</option>
                    <option value="svg">SVG</option>
                </select>
            @endif

            <select x-model="folder" class="zpicker-select" aria-label="Filtrer par dossier">
                <option value="all">Tous les dossiers</option>
                @foreach ($pickerFolders as $folderName)
                    <option value="{{ $folderName }}">{{ $folderName }}</option>
                @endforeach
            </select>
        </div>

        <div class="zpicker-status-row">
            <span class="zpicker-count" x-text="filteredItems.length + ' image(s) disponible(s)'"></span>
            @if ($libraryUrl !== '')
                <a href="{{ $libraryUrl }}" target="_blank" rel="noopener noreferrer" class="zpicker-link">
                    Ouvrir la médiathèque
                </a>
            @endif
        </div>

        {{-- Empty State --}}
        <template x-if="filteredItems.length === 0">
            <div class="zpicker-empty">
                <p>Aucune image ne correspond à votre recherche.</p>
                <button
                    type="button"
                    class="zpicker-clear-btn"
                    @click="search = ''; source = 'all'; type = 'all'; folder = 'all';"
                >
                    Réinitialiser les filtres
                </button>
            </div>
        </template>

        {{-- Scrollable Grid --}}
        <div class="zpicker-grid" x-show="filteredItems.length > 0">
            <template x-for="item in filteredItems" :key="item.id">
                <button
                    type="button"
                    class="zpicker-card"
                    :class="{ 'is-selected': selectedId === item.id }"
                    @click="select(item)"
                    :title="item.name"
                    :aria-pressed="selectedId === item.id ? 'true' : 'false'"
                >
                    <div class="zpicker-thumb">
                        <img :src="item.url" :alt="item.name" loading="lazy" decoding="async">
                        <span
                            class="zpicker-source-chip"
                            :class="{ 'is-upload': item.source === 'storage' }"
                            x-text="item.source_label"
                        ></span>
                        <span class="zpicker-type-chip" x-text="item.extension"></span>
                        <span class="zpicker-check" x-show="selectedId === item.id" aria-hidden="true">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m4.5 10.5 3.5 3.5 7.5-8" />
                            </svg>
                        </span>
                    </div>
                    <div class="zpicker-card-body">
                        <div class="zpicker-name" x-text="item.name"></div>
                        <div class="zpicker-meta" x-text="item.folder + ' · ' + item.size_human"></div>
                    </div>
                </button>
            </template>
        </div>

        {{-- Selected Preview Footer --}}
        <template x-if="selectedItem">
            <div class="zpicker-selected-bar">
                <div class="zpicker-selected-info">
                    <div class="zpicker-selected-thumb">
                        <img :src="selectedItem.url" :alt="selectedItem.name">
                    </div>
                    <div class="zpicker-selected-text">
                        <strong x-text="selectedItem.name"></strong>
                        <span x-text="selectedItem.folder + ' · ' + selectedItem.size_human + ' · ' + selectedItem.relative_url"></span>
                    </div>
                </div>
                <button type="button" class="zpicker-clear-btn" @click="clearSelection()">
                    Effacer la sélection
                </button>
            </div>
        </template>
    </div>
</x-dynamic-component>
