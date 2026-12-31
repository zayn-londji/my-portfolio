<x-filament-panels::page>
    @php
        $library = $this->library;
        $items = $library['items'];
        $stats = $library['stats'];
        $folders = $library['folders'];
        $selectedItem = $this->selectedItem;
    @endphp

    <div class="zmedia-page">
        {{-- KPI Summary --}}
        <div class="ztrack-kpi-grid">
            <div class="ztrack-kpi-card">
                <div class="ztrack-kpi-label">Total médias</div>
                <div class="ztrack-kpi-value">{{ $stats['total'] }}</div>
                <div class="ztrack-kpi-sub">{{ $stats['total_human'] }} au total</div>
            </div>
            <div class="ztrack-kpi-card">
                <div class="ztrack-kpi-label">Images</div>
                <div class="ztrack-kpi-value ztrack-kpi-value--blue">{{ $stats['images'] }}</div>
                <div class="ztrack-kpi-sub">WebP, PNG, JPG, GIF</div>
            </div>
            <div class="ztrack-kpi-card">
                <div class="ztrack-kpi-label">SVG</div>
                <div class="ztrack-kpi-value">{{ $stats['svgs'] }}</div>
                <div class="ztrack-kpi-sub">Logos & icônes vectorielles</div>
            </div>
            <div class="ztrack-kpi-card">
                <div class="ztrack-kpi-label">Vidéos & Audio</div>
                <div class="ztrack-kpi-value ztrack-kpi-value--green">{{ $stats['videos'] + $stats['audio'] }}</div>
                <div class="ztrack-kpi-sub">{{ $stats['videos'] }} vidéo(s) · {{ $stats['audio'] }} audio</div>
            </div>
            <div class="ztrack-kpi-card">
                <div class="ztrack-kpi-label">Documents PDF</div>
                <div class="ztrack-kpi-value">{{ $stats['pdfs'] }}</div>
                <div class="ztrack-kpi-sub">Publics uniquement</div>
            </div>
        </div>

        {{-- Upload Panel (WordPress style) --}}
        @if ($showUploader)
            <div class="ztrack-panel zmedia-upload-panel">
                <h3 class="ztrack-panel-title">Importer de nouveaux fichiers</h3>
                <form wire:submit="saveUploads" class="zmedia-upload-form">
                    <div class="zmedia-upload-row">
                        <div class="zmedia-field">
                            <label for="zmedia-dir" class="zmedia-label">Dossier de destination</label>
                            <select id="zmedia-dir" wire:model="uploadDirectory" class="zmedia-select">
                                @foreach ($this->uploadDirectoryOptions() as $dir => $label)
                                    <option value="{{ $dir }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="zmedia-field zmedia-field--grow">
                            <label for="zmedia-files" class="zmedia-label">Fichiers (Images, SVG, Vidéos MP4/WebM, Audio, PDF · max 50 Mo/fichier)</label>
                            <input
                                id="zmedia-files"
                                type="file"
                                multiple
                                wire:model="uploads"
                                accept=".webp,.png,.jpg,.jpeg,.gif,.avif,.svg,.mp4,.webm,.mov,.mp3,.m4a,.ogg,.wav,.pdf"
                                class="zmedia-file-input"
                            >
                            @error('uploads') <p class="zmedia-error">{{ $message }}</p> @enderror
                            @error('uploads.*') <p class="zmedia-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="zmedia-upload-actions">
                        <span wire:loading wire:target="uploads" class="zmedia-muted">Préparation des fichiers…</span>
                        <span wire:loading.remove wire:target="uploads" class="zmedia-muted">
                            @if (count($uploads) > 0)
                                {{ count($uploads) }} fichier(s) prêt(s) à importer.
                            @else
                                Les uploads sont stockés sur le disque public (`storage/app/public`).
                            @endif
                        </span>
                        <div class="zmedia-btn-group">
                            <button type="button" wire:click="$set('showUploader', false)" class="zmedia-btn zmedia-btn--ghost">
                                Fermer
                            </button>
                            <button type="submit" wire:loading.attr="disabled" class="zmedia-btn zmedia-btn--primary">
                                <span wire:loading.remove wire:target="saveUploads">Importer maintenant</span>
                                <span wire:loading wire:target="saveUploads">Import…</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        @endif

        {{-- Filters Toolbar --}}
        <div class="ztrack-panel zmedia-toolbar">
            <div class="zmedia-type-pills">
                @foreach (\App\Services\MediaLibraryService::TYPE_LABELS as $typeKey => $typeLabel)
                    <button
                        type="button"
                        wire:click="$set('type', @js($typeKey))"
                        class="zmedia-pill {{ $type === $typeKey ? 'is-active' : '' }}"
                    >
                        {{ $typeLabel }}
                    </button>
                @endforeach
            </div>

            <div class="zmedia-controls">
                <input
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Rechercher un nom ou dossier…"
                    class="zmedia-input"
                >

                <select wire:model.live="source" class="zmedia-select">
                    <option value="all">Toutes sources</option>
                    <option value="storage">Uploads (storage)</option>
                    <option value="public_assets">Assets site (public)</option>
                </select>

                <select wire:model.live="folder" class="zmedia-select">
                    <option value="all">Tous dossiers</option>
                    @foreach ($folders as $folderName)
                        <option value="{{ $folderName }}">{{ $folderName }}</option>
                    @endforeach
                </select>

                <select wire:model.live="sort" class="zmedia-select">
                    <option value="newest">Plus récents</option>
                    <option value="name_asc">Nom (A-Z)</option>
                    <option value="size_desc">Plus lourds</option>
                    <option value="size_asc">Plus légers</option>
                </select>

                <div class="zmedia-view-toggle">
                    <button type="button" wire:click="$set('viewMode', 'grid')" class="zmedia-view-btn {{ $viewMode === 'grid' ? 'is-active' : '' }}" title="Vue grille">
                        Grille
                    </button>
                    <button type="button" wire:click="$set('viewMode', 'list')" class="zmedia-view-btn {{ $viewMode === 'list' ? 'is-active' : '' }}" title="Vue liste">
                        Liste
                    </button>
                </div>
            </div>
        </div>

        {{-- Empty State --}}
        @if (count($items) === 0)
            <div class="ztrack-panel zmedia-empty">
                <p class="ztrack-empty">Aucun média ne correspond à vos filtres actuels.</p>
                <button type="button" wire:click="resetFilters" class="zmedia-btn zmedia-btn--ghost">
                    Réinitialiser les filtres
                </button>
            </div>
        @elseif ($viewMode === 'grid')
            {{-- Grid View --}}
            <div class="zmedia-grid">
                @foreach ($items as $item)
                    <button
                        type="button"
                        wire:key="media-{{ $item['id'] }}"
                        wire:click="selectItem(@js($item['id']))"
                        class="zmedia-card {{ $selectedId === $item['id'] ? 'is-selected' : '' }}"
                    >
                        <div class="zmedia-thumb zmedia-checker">
                            @if (in_array($item['type'], ['image', 'svg'], true))
                                <img src="{{ $item['url'] }}" alt="{{ $item['name'] }}" loading="lazy" decoding="async">
                            @elseif ($item['type'] === 'video')
                                <video src="{{ $item['url'] }}" preload="metadata" muted></video>
                                <span class="zmedia-type-chip zmedia-type-chip--video">VIDEO</span>
                            @elseif ($item['type'] === 'audio')
                                <div class="zmedia-doc-badge">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                                    <span>{{ $item['extension'] }}</span>
                                </div>
                            @else
                                <div class="zmedia-doc-badge zmedia-doc-badge--pdf">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    <span>PDF</span>
                                </div>
                            @endif

                            <span class="zmedia-source-chip {{ $item['deletable'] ? 'is-upload' : 'is-asset' }}">
                                {{ $item['source_label'] }}
                            </span>
                        </div>
                        <div class="zmedia-card-body">
                            <div class="zmedia-name" title="{{ $item['name'] }}">{{ $item['name'] }}</div>
                            <div class="zmedia-meta">{{ $item['extension'] }} · {{ $item['size_human'] }}</div>
                        </div>
                    </button>
                @endforeach
            </div>
        @else
            {{-- List View --}}
            <div class="ztrack-panel zmedia-table-wrap">
                <table class="zmedia-table">
                    <thead>
                        <tr>
                            <th>Fichier</th>
                            <th>Type</th>
                            <th>Source</th>
                            <th>Taille</th>
                            <th>Modifié</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr wire:key="media-row-{{ $item['id'] }}">
                                <td>
                                    <div class="zmedia-list-file">
                                        <div class="zmedia-list-thumb zmedia-checker">
                                            @if (in_array($item['type'], ['image', 'svg'], true))
                                                <img src="{{ $item['url'] }}" alt="{{ $item['name'] }}" loading="lazy">
                                            @else
                                                <span>{{ $item['extension'] }}</span>
                                            @endif
                                        </div>
                                        <div>
                                            <div class="zmedia-name">{{ $item['name'] }}</div>
                                            <div class="zmedia-meta">{{ $item['folder'] }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="ztrack-badge ztrack-badge--blue">{{ $item['type_label'] }}</span></td>
                                <td>
                                    <span class="ztrack-badge {{ $item['deletable'] ? 'ztrack-badge--green' : 'ztrack-badge--slate' }}">
                                        {{ $item['source_label'] }}
                                    </span>
                                </td>
                                <td class="zmedia-meta">{{ $item['size_human'] }}</td>
                                <td class="zmedia-meta">{{ $item['modified_label'] }}</td>
                                <td style="text-align:right;">
                                    <button type="button" wire:click="selectItem(@js($item['id']))" class="zmedia-btn zmedia-btn--ghost zmedia-btn--sm">
                                        Détails
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- WordPress-style Attachment Details Modal --}}
        @if ($selectedItem)
            <div class="zmedia-modal-backdrop" wire:click.self="closeInspector" @keydown.escape.window="$wire.closeInspector()">
                <div class="zmedia-modal" role="dialog" aria-modal="true" aria-label="Détails du fichier">
                    <div class="zmedia-modal-head">
                        <h3>Détails du fichier</h3>
                        <button type="button" wire:click="closeInspector" class="zmedia-close-btn" aria-label="Fermer">
                            ✕
                        </button>
                    </div>

                    <div class="zmedia-modal-body">
                        <div class="zmedia-modal-preview zmedia-checker">
                            @if (in_array($selectedItem['type'], ['image', 'svg'], true))
                                <img src="{{ $selectedItem['url'] }}" alt="{{ $selectedItem['name'] }}">
                            @elseif ($selectedItem['type'] === 'video')
                                <video controls playsinline preload="metadata" src="{{ $selectedItem['url'] }}"></video>
                            @elseif ($selectedItem['type'] === 'audio')
                                <audio controls preload="metadata" src="{{ $selectedItem['url'] }}" style="width:100%;max-width:360px;"></audio>
                            @else
                                <iframe src="{{ $selectedItem['url'] }}#toolbar=1" title="{{ $selectedItem['name'] }}"></iframe>
                            @endif
                        </div>

                        <div class="zmedia-modal-meta" x-data="{ copied: null, copy(key, text) { navigator.clipboard.writeText(text); this.copied = key; setTimeout(() => this.copied = null, 1800); } }">
                            <div class="zmedia-meta-block">
                                <div class="zmedia-meta-title">{{ $selectedItem['name'] }}</div>
                                <div class="ztrack-url-box" style="margin-top:0.45rem;">
                                    <span class="ztrack-badge ztrack-badge--blue">{{ $selectedItem['type_label'] }} ({{ $selectedItem['extension'] }})</span>
                                    <span class="ztrack-badge {{ $selectedItem['deletable'] ? 'ztrack-badge--green' : 'ztrack-badge--slate' }}">{{ $selectedItem['source_label'] }}</span>
                                </div>
                            </div>

                            <dl class="zmedia-dl">
                                <div>
                                    <dt>Dossier</dt>
                                    <dd>{{ $selectedItem['folder'] }}</dd>
                                </div>
                                <div>
                                    <dt>Taille</dt>
                                    <dd>{{ $selectedItem['size_human'] }}</dd>
                                </div>
                                @if (! empty($selectedItem['dimensions']))
                                    <div>
                                        <dt>Dimensions</dt>
                                        <dd>{{ $selectedItem['dimensions'] }}</dd>
                                    </div>
                                @endif
                                <div>
                                    <dt>Modifié le</dt>
                                    <dd>{{ $selectedItem['modified_label'] }}</dd>
                                </div>
                            </dl>

                            <div class="zmedia-copy-group">
                                <label class="zmedia-label">URL publique</label>
                                <div class="zmedia-copy-row">
                                    <input type="text" readonly value="{{ $selectedItem['url'] }}" class="zmedia-input">
                                    <button type="button" @click="copy('url', @js($selectedItem['url']))" class="zmedia-btn zmedia-btn--ghost zmedia-btn--sm">
                                        <span x-show="copied !== 'url'">Copier</span>
                                        <span x-show="copied === 'url'" x-cloak>Copié !</span>
                                    </button>
                                </div>
                            </div>

                            <div class="zmedia-copy-group">
                                <label class="zmedia-label">Chemin relatif</label>
                                <div class="zmedia-copy-row">
                                    <input type="text" readonly value="{{ $selectedItem['relative_url'] }}" class="zmedia-input">
                                    <button type="button" @click="copy('rel', @js($selectedItem['relative_url']))" class="zmedia-btn zmedia-btn--ghost zmedia-btn--sm">
                                        <span x-show="copied !== 'rel'">Copier</span>
                                        <span x-show="copied === 'rel'" x-cloak>Copié !</span>
                                    </button>
                                </div>
                            </div>

                            <div class="zmedia-copy-group">
                                <label class="zmedia-label">Markdown</label>
                                <div class="zmedia-copy-row">
                                    <input type="text" readonly value="{{ $selectedItem['markdown'] }}" class="zmedia-input">
                                    <button type="button" @click="copy('md', @js($selectedItem['markdown']))" class="zmedia-btn zmedia-btn--ghost zmedia-btn--sm">
                                        <span x-show="copied !== 'md'">Copier</span>
                                        <span x-show="copied === 'md'" x-cloak>Copié !</span>
                                    </button>
                                </div>
                            </div>

                            <div class="zmedia-modal-actions">
                                <a href="{{ $selectedItem['url'] }}" target="_blank" rel="noopener" class="zmedia-btn zmedia-btn--primary">
                                    Ouvrir
                                </a>
                                <a href="{{ $selectedItem['url'] }}" download="{{ $selectedItem['name'] }}" class="zmedia-btn zmedia-btn--ghost">
                                    Télécharger
                                </a>
                                @if ($selectedItem['deletable'])
                                    <button
                                        type="button"
                                        wire:click="deleteSelected"
                                        wire:confirm="Supprimer définitivement ce fichier ? Cette action est irréversible."
                                        class="zmedia-btn zmedia-btn--danger"
                                    >
                                        Supprimer
                                    </button>
                                @else
                                    <span class="zmedia-muted">Asset protégé (lecture seule)</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
