<div
    class="min-h-screen lg:h-screen lg:overflow-hidden flex flex-col bg-[#e8e8de]"
    x-data="{
        zoom: 0.78,
        mobilePane: 'editor',
        exportOpen: false,
        pageCount: 1,
        pageHeightPx: 1122.5,
        initObserver() {
            const update = () => {
                const sheet = this.$refs.sheetWrap?.querySelector('.cv-sheet');
                if (!sheet) return;
                const format = @js($normalizedDesign['page_format'] ?? 'A4');
                const mmHeight = format === 'letter' ? 279.4 : 297;
                this.pageHeightPx = mmHeight * 3.7795275591;
                const h = sheet.scrollHeight || sheet.getBoundingClientRect().height;
                this.pageCount = Math.max(1, Math.ceil((h - 6) / this.pageHeightPx));
            };
            this.$nextTick(() => {
                update();
                if (window.ResizeObserver && this.$refs.sheetWrap) {
                    const ro = new ResizeObserver(() => update());
                    ro.observe(this.$refs.sheetWrap);
                }
                const mo = new MutationObserver(() => setTimeout(update, 40));
                if (this.$refs.sheetWrap) {
                    mo.observe(this.$refs.sheetWrap, { childList: true, subtree: true, attributes: true, characterData: true });
                }
            });
            window.addEventListener('resize', update);
        },
        dragId: null,
        onDragStart(id) { this.dragId = id; },
        onDropSection(targetId) {
            if (!this.dragId || this.dragId === targetId) return;
            const els = [...this.$refs.sectionsList.querySelectorAll('[data-section-id]')];
            const ids = els.map(el => el.dataset.sectionId);
            const from = ids.indexOf(this.dragId);
            const to = ids.indexOf(targetId);
            if (from === -1 || to === -1) return;
            ids.splice(from, 1);
            ids.splice(to, 0, this.dragId);
            this.dragId = null;
            $wire.reorderSections(ids);
        }
    }"
    x-init="initObserver()"
>
    {{-- Autonomous CV CSS kept in sync with print/PDF --}}
    @include('cv.partials.styles', ['design' => $normalizedDesign, 'fontPairing' => $fontPairing])

    {{-- Top Studio Bar --}}
    <header class="shrink-0 bg-[#0d1118] text-white border-b border-white/10 px-3 sm:px-5 h-auto min-h-[60px] py-2 flex flex-wrap items-center justify-between gap-2.5 z-40">
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
            <a href="{{ route('cv.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-white/90 transition-colors shrink-0">
                <x-icon-arrow direction="left" class="size-3.5" />
                <span class="hidden sm:inline">Mes CV</span>
            </a>
            @if (auth()->user()?->is_admin)
                <a href="{{ url('/'.config('app.admin_path').'/resumes') }}" class="hidden md:inline-flex items-center px-3 py-1.5 rounded-full bg-white/5 hover:bg-white/15 border border-white/10 text-[11px] font-semibold text-white/75 transition-colors shrink-0">
                    Admin
                </a>
            @endif
            <input
                type="text"
                wire:model.live.debounce.400ms="title"
                class="min-w-0 flex-1 max-w-xs sm:max-w-sm bg-white/[0.06] hover:bg-white/[0.1] focus:bg-white/[0.12] border border-white/10 focus:border-[#2563eb] rounded-lg px-3 py-1.5 text-xs sm:text-sm font-semibold text-white focus:outline-none"
                placeholder="Titre du CV"
            >
            <select
                wire:model.live="locale"
                class="bg-white/[0.08] border border-white/10 rounded-lg px-2 py-1.5 text-[11px] font-semibold text-white focus:outline-none shrink-0"
                title="Langue des libellés automatiques du CV"
            >
                @foreach ($locales as $code => $label)
                    <option value="{{ $code }}" class="text-[#0d1118]">{{ strtoupper($code) }}</option>
                @endforeach
            </select>
            <span class="hidden xl:inline-flex items-center gap-1.5 text-[11px] text-emerald-300 shrink-0" wire:loading.remove>
                <span class="size-1.5 rounded-full bg-emerald-400"></span>
                <span>{{ $savedAt ? 'Enregistré '.$savedAt : 'Prêt' }}</span>
            </span>
            <span class="hidden xl:inline-flex items-center gap-1.5 text-[11px] text-sky-300 shrink-0" wire:loading>
                <span>Sauvegarde...</span>
            </span>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            {{-- Page Count Indicator --}}
            <span
                class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold"
                :class="pageCount === 1 ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-200'"
            >
                <span x-text="pageCount"></span>
                <span x-text="pageCount > 1 ? 'pages' : 'page'"></span>
            </span>

            {{-- Zoom Control (Desktop) --}}
            <div class="hidden lg:flex items-center bg-white/[0.08] rounded-full p-0.5 text-[11px] font-semibold">
                <button type="button" @click="zoom = Math.max(0.5, Number((zoom - 0.1).toFixed(2)))" class="px-2 py-1 hover:text-[#60a5fa] cursor-pointer" aria-label="Zoom arrière">-</button>
                <span class="px-1.5 min-w-[42px] text-center" x-text="Math.round(zoom * 100) + '%'"></span>
                <button type="button" @click="zoom = Math.min(1.25, Number((zoom + 0.1).toFixed(2)))" class="px-2 py-1 hover:text-[#60a5fa] cursor-pointer" aria-label="Zoom avant">+</button>
            </div>

            {{-- Quick Share Button + Direct PDF Download + Export Dropdown --}}
            @php $activeShareLinksCount = $shareLinks->where('is_active', true)->count(); @endphp
            <button
                type="button"
                wire:click="openShareTab"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors cursor-pointer"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                <span>Partager</span>
                @if ($activeShareLinksCount > 0)
                    <span class="px-1.5 py-0.2 rounded-full bg-[#2563eb] text-white text-[10px] font-bold leading-tight">{{ $activeShareLinksCount }}</span>
                @endif
            </button>
            @if ($serverPdfAvailable)
                <a href="{{ route('cv.export.pdf', $resume) }}" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold transition-colors">
                    <span>Télécharger PDF</span>
                </a>
            @endif
            <div class="relative" @click.outside="exportOpen = false">
                <button type="button" @click="exportOpen = !exportOpen" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full {{ $serverPdfAvailable ? 'bg-white/10 hover:bg-white/20 text-white' : 'bg-[#2563eb] hover:bg-[#1d4ed8] text-white' }} text-xs font-semibold transition-colors cursor-pointer">
                    <span>{{ $serverPdfAvailable ? 'Plus' : 'Exporter' }}</span>
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div x-show="exportOpen" x-cloak x-transition class="absolute right-0 mt-2 w-60 rounded-2xl bg-white text-[#0d1118] border border-black/10 shadow-2xl p-1.5 z-50">
                    @if ($serverPdfAvailable)
                        <a href="{{ route('cv.export.pdf', $resume) }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-[#f5f5e9] text-xs font-semibold">
                            <span>Télécharger PDF (1-clic)</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800">{{ strtoupper($activePdfDriver) }}</span>
                        </a>
                    @endif
                    <a href="{{ route('cv.print', $resume) }}" target="_blank" rel="noopener" class="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-[#f5f5e9] text-xs font-semibold">
                        <span>Aperçu &amp; Impression A4/PDF</span>
                        <x-icon-arrow direction="up-right" class="size-3.5 text-[#616161]" />
                    </a>
                    <div class="my-1 border-t border-black/[0.06]"></div>
                    <a href="{{ route('cv.export.docx', $resume) }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-[#f5f5e9] text-xs font-medium text-[#374151]">
                        <span>Export Word editable</span>
                        <span class="text-[10px] text-[#2563eb] font-semibold">.docx</span>
                    </a>
                    <a href="{{ route('cv.export.json', $resume) }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-[#f5f5e9] text-xs font-medium text-[#374151]">
                        <span>Export JSON (zayn-cv/v1)</span>
                        <span class="text-[10px] text-[#9c9c9c]">.json</span>
                    </a>
                    <a href="{{ route('cv.export.txt', $resume) }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-[#f5f5e9] text-xs font-medium text-[#374151]">
                        <span>Export Texte brut ATS</span>
                        <span class="text-[10px] text-[#9c9c9c]">.txt</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    {{-- Mobile Switcher --}}
    <div class="lg:hidden grid grid-cols-2 bg-white border-b border-black/10 p-1.5 gap-1.5 sticky top-0 z-30">
        <button type="button" @click="mobilePane = 'editor'" class="py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer" :class="mobilePane === 'editor' ? 'bg-[#0d1118] text-white' : 'text-[#4b5563]'">
            Éditeur
        </button>
        <button type="button" @click="mobilePane = 'preview'" class="py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer" :class="mobilePane === 'preview' ? 'bg-[#0d1118] text-white' : 'text-[#4b5563]'">
            Aperçu A4 (<span x-text="pageCount"></span>p)
        </button>
    </div>

    {{-- Split-Screen Workspace --}}
    <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-[460px_1fr] xl:grid-cols-[500px_1fr]">
        {{-- LEFT: Structured Editor Panel --}}
        <aside class="bg-[#f7f7ed] border-r border-black/10 flex flex-col min-h-0 lg:overflow-hidden" :class="mobilePane === 'editor' ? 'flex' : 'hidden lg:flex'">
            {{-- Editor Tabs --}}
            <nav class="shrink-0 grid grid-cols-5 bg-white border-b border-black/[0.08] p-1.5 gap-1">
                @foreach (['identity' => 'Identité', 'content' => 'Contenu', 'templates' => 'Modèles', 'layout' => 'Design', 'pro' => 'Outils'] as $tabKey => $tabLabel)
                    <button
                        type="button"
                        wire:click="setTab('{{ $tabKey }}')"
                        class="py-2 px-1 rounded-xl text-[10.5px] font-semibold transition-colors cursor-pointer relative"
                        :class="'{{ $activeTab }}' === '{{ $tabKey }}' ? 'bg-[#0d1118] text-white shadow-sm' : 'text-[#4b5563] hover:bg-[#f5f5e9]'"
                    >
                        {{ $tabLabel }}
                        @if ($tabKey === 'pro')
                            <span class="ml-0.5 text-[9px] font-bold {{ $atsAnalysis['score'] >= 80 ? 'text-emerald-400' : 'text-amber-400' }}">{{ $atsAnalysis['score'] }}</span>
                        @endif
                    </button>
                @endforeach
            </nav>

            {{-- Scrollable Editor Content --}}
            <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-5">
                @if ($activeTab === 'identity')
                    {{-- Photo & Master toggle --}}
                    <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Photo &amp; Statut</h3>
                            <label class="inline-flex items-center gap-2 text-[11px] font-semibold text-[#374151] cursor-pointer">
                                <input type="checkbox" wire:model.live="isMaster" class="rounded border-black/20 text-[#2563eb]">
                                <span>CV Maître</span>
                            </label>
                        </div>

                        <div class="flex items-center gap-4">
                            @if ($photoUrl)
                                <img src="{{ $photoUrl }}" alt="Photo" class="size-16 rounded-2xl object-cover border border-black/10 shrink-0">
                            @else
                                <div class="size-16 rounded-2xl bg-[#f5f5e9] border border-dashed border-black/20 flex items-center justify-center text-[10px] font-semibold text-[#616161] shrink-0">
                                    Photo
                                </div>
                            @endif
                            <div class="flex-1 min-w-0 space-y-2">
                                <label class="inline-flex items-center px-3 py-1.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-[11px] font-semibold cursor-pointer transition-colors">
                                    <span>{{ $photoUrl ? 'Changer la photo' : 'Ajouter une photo' }}</span>
                                    <input type="file" wire:model="photoUpload" accept="image/png,image/jpeg,image/webp" class="sr-only">
                                </label>
                                @if ($photoUrl)
                                    <button type="button" wire:click="removePhoto" class="ml-2 text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">Retirer</button>
                                @endif
                                <p class="text-[10px] text-[#737373]">Stockée de façon privée (JPG/PNG/WebP, max 3 Mo).</p>
                                @error('photoUpload') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Basic fields --}}
                    <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Identité &amp; Coordonnées</h3>

                        <div>
                            <label class="block text-[11px] font-semibold text-[#374151] mb-1">Nom complet</label>
                            <input type="text" wire:model.live.debounce.300ms="basics.full_name" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs focus:outline-none focus:border-[#2563eb]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#374151] mb-1">Titre / Poste visé</label>
                            <input type="text" wire:model.live.debounce.300ms="basics.headline" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs focus:outline-none focus:border-[#2563eb]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#374151] mb-1">Accroche courte (optionnel)</label>
                            <input type="text" wire:model.live.debounce.300ms="basics.tagline" placeholder="Ex. Acquisition · Web · Automatisation IA" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs focus:outline-none focus:border-[#2563eb]">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#374151] mb-1">Email</label>
                                <input type="email" wire:model.live.debounce.300ms="basics.email" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs focus:outline-none focus:border-[#2563eb]">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#374151] mb-1">Téléphone</label>
                                <input type="text" wire:model.live.debounce.300ms="basics.phone" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs focus:outline-none focus:border-[#2563eb]">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#374151] mb-1">Localisation</label>
                                <input type="text" wire:model.live.debounce.300ms="basics.location" placeholder="Ex. Douala / Remote Europe" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs focus:outline-none focus:border-[#2563eb]">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#374151] mb-1">Disponibilité / Mobilité</label>
                                <input type="text" wire:model.live.debounce.300ms="basics.mobility" placeholder="Ex. Remote, Permis B" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs focus:outline-none focus:border-[#2563eb]">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#374151] mb-1">Site web / Portfolio</label>
                            <input type="text" wire:model.live.debounce.300ms="basics.website" placeholder="https://zaynlondji.com" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs focus:outline-none focus:border-[#2563eb]">
                        </div>
                    </div>

                    {{-- Social Links --}}
                    <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Liens sociaux</h3>
                            <button type="button" wire:click="addSocialLink" class="text-[11px] font-semibold text-[#2563eb] hover:underline cursor-pointer">+ Ajouter</button>
                        </div>
                        @forelse ($basics['links'] ?? [] as $li => $link)
                            <div class="grid grid-cols-12 gap-2 items-center" wire:key="link-{{ $li }}">
                                <select wire:model.live="basics.links.{{ $li }}.platform" class="col-span-3 rounded-lg border border-black/15 px-1.5 py-1.5 text-[11px]">
                                    <option value="linkedin">LinkedIn</option>
                                    <option value="github">GitHub</option>
                                    <option value="globe">Site</option>
                                    <option value="link">Autre</option>
                                </select>
                                <input type="text" wire:model.live.debounce.300ms="basics.links.{{ $li }}.label" placeholder="Libellé" class="col-span-3 rounded-lg border border-black/15 px-2 py-1.5 text-[11px]">
                                <input type="text" wire:model.live.debounce.300ms="basics.links.{{ $li }}.url" placeholder="https://..." class="col-span-5 rounded-lg border border-black/15 px-2 py-1.5 text-[11px]">
                                <button type="button" wire:click="removeSocialLink({{ $li }})" class="col-span-1 text-rose-600 text-xs font-bold cursor-pointer" aria-label="Supprimer">×</button>
                            </div>
                        @empty
                            <p class="text-[11px] text-[#737373]">Aucun lien ajouté (LinkedIn, GitHub, Behance...).</p>
                        @endforelse
                    </div>

                    {{-- Executive KPIs --}}
                    <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Chiffres clés (Executive)</h3>
                                <p class="text-[10px] text-[#737373]">Affichés en bandeau sous l’en-tête sur le template Executive.</p>
                            </div>
                            <button type="button" wire:click="addKpi" class="text-[11px] font-semibold text-[#2563eb] hover:underline cursor-pointer">+ KPI</button>
                        </div>
                        @foreach ($basics['kpis'] ?? [] as $ki => $kpi)
                            <div class="grid grid-cols-12 gap-2 items-center" wire:key="kpi-{{ $ki }}">
                                <input type="text" wire:model.live.debounce.300ms="basics.kpis.{{ $ki }}.value" placeholder="+180%" class="col-span-4 rounded-lg border border-black/15 px-2 py-1.5 text-[11px] font-semibold">
                                <input type="text" wire:model.live.debounce.300ms="basics.kpis.{{ $ki }}.label" placeholder="Trafic organique" class="col-span-7 rounded-lg border border-black/15 px-2 py-1.5 text-[11px]">
                                <button type="button" wire:click="removeKpi({{ $ki }})" class="col-span-1 text-rose-600 text-xs font-bold cursor-pointer">×</button>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($activeTab === 'content')
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] text-[#616161]">Glissez-déposez les blocs ou utilisez les flèches pour réordonner.</p>
                        @if (auth()->user()?->is_admin)
                            <button type="button" wire:click="openCaseStudyImporter" class="px-3 py-1 rounded-full bg-[#2563eb]/10 hover:bg-[#2563eb] hover:text-white text-[#2563eb] text-[10px] font-semibold transition-colors cursor-pointer shrink-0">
                                + Études de cas
                            </button>
                        @endif
                    </div>

                    {{-- Case Study Importer Drawer (Admin Only) --}}
                    @if ($showCaseStudyPicker && auth()->user()?->is_admin)
                        <div class="rounded-2xl bg-[#0d1118] text-white p-4 space-y-3 shadow-lg">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold">Importer depuis mes Études de cas</h4>
                                <button type="button" wire:click="$set('showCaseStudyPicker', false)" class="text-[11px] text-white/70 hover:text-white cursor-pointer">Fermer</button>
                            </div>
                            <div class="max-h-48 overflow-y-auto space-y-1.5 pr-1">
                                @foreach ($caseStudies as $cs)
                                    <label class="flex items-start gap-2.5 p-2 rounded-xl bg-white/5 hover:bg-white/10 cursor-pointer text-[11px]">
                                        <input type="checkbox" wire:model="selectedCaseStudyIds" value="{{ $cs->id }}" class="mt-0.5 rounded border-white/30 text-[#2563eb]">
                                        <span>
                                            <strong class="text-white">{{ $cs->client_name }}</strong> — {{ $cs->title }}
                                            @if ($cs->timeline) <span class="text-white/50">({{ $cs->timeline }})</span> @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <button type="button" wire:click="importCaseStudies" class="w-full py-2 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold cursor-pointer">
                                Ajouter dans Projets &amp; Réalisations
                            </button>
                        </div>
                    @endif

                    {{-- Sections Accordion + Drag & Drop --}}
                    <div class="space-y-2.5" x-ref="sectionsList">
                        @foreach ($sections as $sIdx => $section)
                            @php
                                $sId = $section['id'];
                                $sType = $section['type'];
                                $isOpen = $openSectionId === $sId;
                                $isEnabled = (bool) ($section['enabled'] ?? true);
                            @endphp
                            <div
                                wire:key="sec-{{ $sId }}"
                                data-section-id="{{ $sId }}"
                                draggable="true"
                                @dragstart="onDragStart('{{ $sId }}')"
                                @dragover.prevent
                                @drop.prevent="onDropSection('{{ $sId }}')"
                                class="rounded-2xl bg-white border transition-colors {{ $isEnabled ? 'border-black/[0.08]' : 'border-dashed border-black/15 opacity-70' }}"
                            >
                                <div class="flex items-center justify-between gap-2 px-3 py-2.5">
                                    <button type="button" wire:click="toggleOpenSection('{{ $sId }}')" class="flex items-center gap-2 min-w-0 flex-1 text-left cursor-pointer">
                                        <span class="text-[#9c9c9c] cursor-grab text-xs select-none" title="Glisser pour réordonner">::</span>
                                        <span class="text-xs font-bold text-[#0d1118] truncate">{{ $section['title'] }}</span>
                                        @if ($sType !== 'summary')
                                            <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-[#f5f5e9] text-[#616161] font-semibold">{{ count($section['items'] ?? []) }}</span>
                                        @endif
                                    </button>
                                    <div class="flex items-center gap-1 shrink-0">
                                        @if ($activeTemplateMeta['supports_sidebar'] ?? false)
                                            <button
                                                type="button"
                                                wire:click="setSectionColumn('{{ $sId }}', '{{ ($section['column'] ?? 'main') === 'sidebar' ? 'main' : 'sidebar' }}')"
                                                class="px-2 py-0.5 rounded text-[9px] font-bold uppercase cursor-pointer {{ ($section['column'] ?? 'main') === 'sidebar' ? 'bg-[#2563eb]/10 text-[#2563eb]' : 'bg-black/5 text-[#4b5563]' }}"
                                                title="Basculer entre colonne principale et colonne latérale"
                                            >
                                                {{ ($section['column'] ?? 'main') === 'sidebar' ? 'Lat.' : 'Princ.' }}
                                            </button>
                                        @endif
                                        @if ($sIdx > 0)
                                            <button
                                                type="button"
                                                wire:click="toggleSectionPageBreak('{{ $sId }}')"
                                                class="px-1.5 py-0.5 rounded text-[9px] font-bold cursor-pointer {{ ($section['page_break_before'] ?? false) ? 'bg-amber-500 text-white' : 'bg-black/5 text-[#616161] hover:bg-amber-100 hover:text-amber-800' }}"
                                                title="Forcer un saut de page avant cette section"
                                            >
                                                P.2
                                            </button>
                                        @endif
                                        <button type="button" wire:click="moveSection('{{ $sId }}', 'up')" class="size-6 rounded hover:bg-[#f5f5e9] text-[#4b5563] text-[10px] cursor-pointer" title="Monter">▲</button>
                                        <button type="button" wire:click="moveSection('{{ $sId }}', 'down')" class="size-6 rounded hover:bg-[#f5f5e9] text-[#4b5563] text-[10px] cursor-pointer" title="Descendre">▼</button>
                                        <button type="button" wire:click="toggleSection('{{ $sId }}')" class="px-1.5 py-0.5 rounded text-[10px] font-semibold cursor-pointer {{ $isEnabled ? 'text-emerald-700 bg-emerald-50' : 'text-[#616161] bg-black/5' }}" title="Afficher / Masquer sans supprimer">
                                            {{ $isEnabled ? 'On' : 'Off' }}
                                        </button>
                                        <button type="button" wire:click="removeSection('{{ $sId }}')" wire:confirm="Supprimer définitivement cette section ?" class="size-6 rounded hover:bg-rose-50 text-rose-600 text-xs font-bold cursor-pointer" title="Supprimer">×</button>
                                    </div>
                                </div>

                                @if ($isOpen)
                                    <div class="px-3.5 pb-4 pt-2 border-t border-black/[0.06] space-y-3">
                                        <div>
                                            <label class="block text-[10px] font-semibold uppercase tracking-wide text-[#737373] mb-1">Titre affiché</label>
                                            <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.title" class="w-full rounded-lg border border-black/15 px-3 py-1.5 text-xs font-semibold">
                                        </div>

                                        @if ($sType === 'summary')
                                            <div>
                                                <label class="block text-[10px] font-semibold uppercase tracking-wide text-[#737373] mb-1">Texte (astuce : **gras**)</label>
                                                <textarea wire:model.live.debounce.350ms="sections.{{ $sIdx }}.content" rows="4" class="w-full rounded-lg border border-black/15 px-3 py-2 text-xs leading-relaxed"></textarea>
                                            </div>
                                        @else
                                            <div class="space-y-2.5">
                                                @foreach ($section['items'] ?? [] as $iIdx => $item)
                                                    @php $itEnabled = (bool) ($item['enabled'] ?? true); @endphp
                                                    <div wire:key="it-{{ $item['id'] }}" class="rounded-xl border p-3 space-y-2 {{ $itEnabled ? 'bg-[#f7f7ed]/70 border-black/[0.08]' : 'bg-black/[0.02] border-dashed border-black/15 opacity-65' }}">
                                                        <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-black/[0.05]">
                                                            <span class="text-[10px] font-bold text-[#4b5563]">#{{ $iIdx + 1 }}</span>
                                                            <div class="flex items-center gap-1">
                                                                <button type="button" wire:click="moveItem('{{ $sId }}', '{{ $item['id'] }}', 'up')" class="px-1 text-[10px] text-[#4b5563] hover:text-[#0d1118] cursor-pointer">▲</button>
                                                                <button type="button" wire:click="moveItem('{{ $sId }}', '{{ $item['id'] }}', 'down')" class="px-1 text-[10px] text-[#4b5563] hover:text-[#0d1118] cursor-pointer">▼</button>
                                                                <button type="button" wire:click="duplicateItem('{{ $sId }}', '{{ $item['id'] }}')" class="px-1.5 py-0.5 rounded bg-white text-[10px] font-semibold text-[#4b5563] hover:text-[#2563eb] cursor-pointer">Dup.</button>
                                                                <button type="button" wire:click="toggleItem('{{ $sId }}', '{{ $item['id'] }}')" class="px-1.5 py-0.5 rounded text-[10px] font-semibold cursor-pointer {{ $itEnabled ? 'bg-emerald-100 text-emerald-800' : 'bg-black/10 text-[#4b5563]' }}">{{ $itEnabled ? 'On' : 'Off' }}</button>
                                                                <button type="button" wire:click="removeItem('{{ $sId }}', '{{ $item['id'] }}')" class="px-1 text-rose-600 font-bold text-xs cursor-pointer">×</button>
                                                            </div>
                                                        </div>

                                                        @switch($sType)
                                                            @case('experience')
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.role" placeholder="Poste occupé" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.company" placeholder="Entreprise" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.location" placeholder="Ville / Pays" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                </div>
                                                                <div class="grid grid-cols-12 gap-2 items-center">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.start_date" placeholder="YYYY-MM" class="col-span-4 rounded-lg border border-black/15 bg-white px-2 py-1.5 text-[11px]">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.end_date" placeholder="YYYY-MM" class="col-span-4 rounded-lg border border-black/15 bg-white px-2 py-1.5 text-[11px]" @disabled((bool) ($item['current'] ?? false))>
                                                                    <label class="col-span-4 inline-flex items-center gap-1 text-[10px] font-semibold cursor-pointer">
                                                                        <input type="checkbox" wire:model.live="sections.{{ $sIdx }}.items.{{ $iIdx }}.current" class="rounded border-black/20 text-[#2563eb]">
                                                                        <span>En cours</span>
                                                                    </label>
                                                                </div>
                                                                <textarea wire:model.live.debounce.350ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.highlights" rows="3" placeholder="1 résultat par ligne (astuce : **+40 % de leads**)" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs"></textarea>
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.tags" placeholder="Tags (SEO, Laravel...)" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-[11px]">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.url" placeholder="Lien entreprise (opt.)" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-[11px]">
                                                                </div>
                                                                @break

                                                            @case('education')
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.degree" placeholder="Diplôme" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.school" placeholder="École / Université" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.location" placeholder="Ville" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                </div>
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.start_date" placeholder="Début (ex. 2018)" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-[11px]">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.end_date" placeholder="Fin (ex. 2021)" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-[11px]">
                                                                </div>
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.details" placeholder="Mention / Spécialité" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-[11px]">
                                                                @break

                                                            @case('skills')
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.category" placeholder="Catégorie (ex. Acquisition & Data)" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <textarea wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.items" rows="2" placeholder="Séparées par des virgules : SEO, Google Ads, GA4..." class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs"></textarea>
                                                                <div class="flex items-center gap-2 text-[10px] text-[#4b5563]">
                                                                    <span>Niveau : {{ $item['level'] ?? 80 }}%</span>
                                                                    <input type="range" min="10" max="100" step="5" wire:model.live="sections.{{ $sIdx }}.items.{{ $iIdx }}.level" class="flex-1 accent-[#2563eb]">
                                                                </div>
                                                                @break

                                                            @case('languages')
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.name" placeholder="Langue" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.level_label" placeholder="Ex. C1 / Courant" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                </div>
                                                                <div class="flex items-center gap-2 text-[10px] text-[#4b5563]">
                                                                    <span>Maîtrise : {{ $item['level'] ?? 80 }}%</span>
                                                                    <input type="range" min="10" max="100" step="5" wire:model.live="sections.{{ $sIdx }}.items.{{ $iIdx }}.level" class="flex-1 accent-[#2563eb]">
                                                                </div>
                                                                @break

                                                            @case('projects')
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.name" placeholder="Nom du projet" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.role" placeholder="Rôle / Catégorie" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.date" placeholder="Année / Durée" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                </div>
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.impact" placeholder="Impact chiffré (ex. +120% trafic)" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-[11px]">
                                                                <textarea wire:model.live.debounce.350ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.description" rows="2" placeholder="Description courte" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs"></textarea>
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.tags" placeholder="Stack / Livrables" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-[11px]">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.url" placeholder="https://..." class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-[11px]">
                                                                </div>
                                                                @break

                                                            @case('certifications')
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.name" placeholder="Certification" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.issuer" placeholder="Organisme" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.date" placeholder="Année" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                </div>
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.url" placeholder="Lien justificatif (opt.)" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-[11px]">
                                                                @break

                                                            @case('interests')
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.label" placeholder="Centre d’intérêt" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.details" placeholder="Précision (optionnel)" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                @break

                                                            @case('references')
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.name" placeholder="Nom" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.role" placeholder="Poste & Entreprise" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.contact" placeholder="Email / Téléphone" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                @break

                                                            @case('publications')
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.title" placeholder="Titre" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.publisher" placeholder="Média / Conférence" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.date" placeholder="Date" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                </div>
                                                                <textarea wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.summary" rows="2" placeholder="Résumé" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs"></textarea>
                                                                @break

                                                            @case('awards')
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.title" placeholder="Prix / Distinction" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.issuer" placeholder="Organisation" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.date" placeholder="Année" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                </div>
                                                                @break

                                                            @case('volunteering')
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.role" placeholder="Rôle" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.organization" placeholder="Organisation" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                <textarea wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.summary" rows="2" placeholder="Impact / Missions" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs"></textarea>
                                                                @break

                                                            @default
                                                                <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.title" placeholder="Titre" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                                                <div class="grid grid-cols-2 gap-2">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.subtitle" placeholder="Sous-titre" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                    <input type="text" wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.date" placeholder="Date" class="rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs">
                                                                </div>
                                                                <textarea wire:model.live.debounce.300ms="sections.{{ $sIdx }}.items.{{ $iIdx }}.description" rows="2" placeholder="Description" class="w-full rounded-lg border border-black/15 bg-white px-2.5 py-1.5 text-xs"></textarea>
                                                        @endswitch
                                                    </div>
                                                @endforeach
                                                <button type="button" wire:click="addItem('{{ $sId }}')" class="w-full py-2 rounded-xl border border-dashed border-[#2563eb]/50 text-[#2563eb] hover:bg-[#2563eb]/5 text-[11px] font-semibold cursor-pointer">
                                                    + Ajouter un élément
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- Add Section Buttons --}}
                    <div class="rounded-2xl bg-white border border-black/[0.06] p-4">
                        <h4 class="text-[10px] font-bold uppercase tracking-wider text-[#737373] mb-2.5">Ajouter une section</h4>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($sectionTypes as $typeKey => $meta)
                                <button type="button" wire:click="addSection('{{ $typeKey }}')" class="px-2.5 py-1 rounded-full bg-[#f5f5e9] hover:bg-[#0d1118] hover:text-white text-[10px] font-semibold text-[#0d1118] transition-colors cursor-pointer">
                                    + {{ $meta['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($activeTab === 'templates')
                    <div class="space-y-3">
                        <p class="text-[11px] text-[#616161]">Changez de template en 1 clic — toutes vos données sont conservées.</p>
                        @foreach ($templates as $key => $tpl)
                            <button
                                type="button"
                                wire:click="selectTemplate('{{ $key }}')"
                                class="w-full text-left rounded-2xl p-4 border transition-all cursor-pointer {{ $template === $key ? 'bg-[#0d1118] text-white border-[#0d1118] shadow-lg' : 'bg-white text-[#0d1118] border-black/[0.08] hover:border-[#2563eb]' }}"
                            >
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-1.5">
                                        @foreach ($tpl['preview_colors'] as $c)
                                            <span class="size-3.5 rounded-full border border-black/15" style="background: {{ $c }}"></span>
                                        @endforeach
                                        @if (filled($tpl['badge'] ?? null))
                                            <span class="ml-1 px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider {{ $template === $key ? 'bg-white/15 text-white/90' : 'bg-[#f5f5e9] text-[#4b5563]' }}">{{ $tpl['badge'] }}</span>
                                        @endif
                                    </div>
                                    @if ($template === $key)
                                        <span class="px-2 py-0.5 rounded-full bg-[#2563eb] text-white text-[10px] font-bold">Actif</span>
                                    @endif
                                </div>
                                <p class="text-sm font-bold">{{ $tpl['name'] }}</p>
                                <p class="mt-0.5 text-[11px] {{ $template === $key ? 'text-white/70' : 'text-[#616161]' }}">{{ $tpl['tagline'] }}</p>
                            </button>
                        @endforeach
                    </div>
                @endif

                @if ($activeTab === 'layout')
                    {{-- Palettes --}}
                    <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Palettes rapides</h3>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ($palettes as $pk => $pal)
                                <button type="button" wire:click="applyPalette('{{ $pk }}')" class="flex items-center gap-2 p-2 rounded-xl border border-black/10 hover:border-[#2563eb] text-left cursor-pointer">
                                    <span class="flex items-center shrink-0">
                                        <span class="size-4 rounded-full" style="background: {{ $pal['primary'] }}"></span>
                                        <span class="size-4 rounded-full -ml-1.5 border border-white" style="background: {{ $pal['accent'] }}"></span>
                                    </span>
                                    <span class="text-[11px] font-semibold text-[#0d1118] truncate">{{ $pal['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-3 gap-2 pt-2">
                            <label class="text-[10px] font-semibold text-[#4b5563]">
                                Principal
                                <input type="color" wire:model.live="design.primary_color" class="mt-1 w-full h-8 rounded cursor-pointer border border-black/10">
                            </label>
                            <label class="text-[10px] font-semibold text-[#4b5563]">
                                Accent
                                <input type="color" wire:model.live="design.accent_color" class="mt-1 w-full h-8 rounded cursor-pointer border border-black/10">
                            </label>
                            <label class="text-[10px] font-semibold text-[#4b5563]">
                                Barre lat.
                                <input type="color" wire:model.live="design.sidebar_bg" class="mt-1 w-full h-8 rounded cursor-pointer border border-black/10">
                            </label>
                        </div>
                    </div>

                    {{-- Typography & Format --}}
                    <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Typographie &amp; Format</h3>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#374151] mb-1">Paire de polices</label>
                            <select wire:model.live="design.font_pairing" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                @foreach ($fontPairings as $fk => $fp)
                                    <option value="{{ $fk }}">{{ $fp['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#374151] mb-1">Format papier</label>
                                <select wire:model.live="design.page_format" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                    <option value="A4">A4 (210 × 297 mm)</option>
                                    <option value="letter">US Letter (8.5 × 11 in)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#374151] mb-1">Format dates</label>
                                <select wire:model.live="design.date_format" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                    <option value="month_year">Janv. 2024</option>
                                    <option value="numeric">01/2024</option>
                                    <option value="year">2024</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Density & Fit to 1 page --}}
                    <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Densité &amp; Espacements</h3>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['compact' => 'Compact (1p)', 'balanced' => 'Équilibré', 'airy' => 'Aéré'] as $dk => $dl)
                                <button
                                    type="button"
                                    wire:click="applyDensity('{{ $dk }}')"
                                    class="py-2 rounded-xl text-[11px] font-semibold border cursor-pointer {{ ($design['density'] ?? 'balanced') === $dk ? 'bg-[#0d1118] text-white border-[#0d1118]' : 'bg-[#f7f7ed] text-[#0d1118] border-black/10' }}"
                                >
                                    {{ $dl }}
                                </button>
                            @endforeach
                        </div>
                        <div class="space-y-2.5 pt-1 text-[11px] text-[#374151]">
                            <label class="block">
                                <span class="block mb-1 font-semibold">Style des séparateurs</span>
                                <select wire:model.live="design.divider_style" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                    <option value="none">Aucun (épuré typographique)</option>
                                    <option value="underline-thin">Filet fin sous le titre</option>
                                    <option value="top-rule">Ligne aérée au-dessus de la section</option>
                                    <option value="accent-bar">Barre d’accent verticale à gauche</option>
                                </select>
                            </label>
                            <label class="block">
                                <div class="flex justify-between mb-1"><span>Espacement entre sections</span><strong>{{ $design['section_gap'] ?? 20 }} px</strong></div>
                                <input type="range" min="10" max="34" step="1" wire:model.live="design.section_gap" class="w-full accent-[#2563eb]">
                            </label>
                            <label class="block">
                                <div class="flex justify-between mb-1"><span>Espacement entre éléments</span><strong>{{ $design['item_gap'] ?? 12 }} px</strong></div>
                                <input type="range" min="6" max="24" step="1" wire:model.live="design.item_gap" class="w-full accent-[#2563eb]">
                            </label>
                            <label class="block">
                                <div class="flex justify-between mb-1"><span>Espacement entre puces</span><strong>{{ $design['bullet_gap'] ?? 4 }} px</strong></div>
                                <input type="range" min="1" max="10" step="1" wire:model.live="design.bullet_gap" class="w-full accent-[#2563eb]">
                            </label>
                            <label class="block">
                                <div class="flex justify-between mb-1"><span>Taille du texte</span><strong>{{ $design['font_size_scale'] ?? 100 }}%</strong></div>
                                <input type="range" min="85" max="115" step="1" wire:model.live="design.font_size_scale" class="w-full accent-[#2563eb]">
                            </label>
                            <label class="block">
                                <div class="flex justify-between mb-1"><span>Interligne</span><strong>{{ $design['line_height'] ?? 1.48 }}</strong></div>
                                <input type="range" min="1.15" max="1.8" step="0.02" wire:model.live="design.line_height" class="w-full accent-[#2563eb]">
                            </label>
                            <label class="block">
                                <div class="flex justify-between mb-1"><span>Interligne du résumé</span><strong>{{ $design['summary_line_height'] ?? 1.62 }}</strong></div>
                                <input type="range" min="1.2" max="2.0" step="0.02" wire:model.live="design.summary_line_height" class="w-full accent-[#2563eb]">
                            </label>
                            <label class="block">
                                <div class="flex justify-between mb-1"><span>Aération de l’en-tête</span><strong>{{ $design['header_gap'] ?? 9 }} px</strong></div>
                                <input type="range" min="3" max="20" step="1" wire:model.live="design.header_gap" class="w-full accent-[#2563eb]">
                            </label>
                            <label class="block">
                                <div class="flex justify-between mb-1"><span>Marge haute (Top)</span><strong>{{ $design['margin_top_mm'] ?? 16 }} mm</strong></div>
                                <input type="range" min="8" max="28" step="1" wire:model.live="design.margin_top_mm" class="w-full accent-[#2563eb]">
                            </label>
                            <label class="block">
                                <div class="flex justify-between mb-1"><span>Marge basse (Bottom)</span><strong>{{ $design['margin_bottom_mm'] ?? 14 }} mm</strong></div>
                                <input type="range" min="8" max="28" step="1" wire:model.live="design.margin_bottom_mm" class="w-full accent-[#2563eb]">
                            </label>
                            <label class="block">
                                <div class="flex justify-between mb-1"><span>Marges gauche / droite</span><strong>{{ $design['margin_mm'] ?? 13 }} mm</strong></div>
                                <input type="range" min="6" max="24" step="1" wire:model.live="design.margin_mm" class="w-full accent-[#2563eb]">
                            </label>
                            @if ($activeTemplateMeta['supports_sidebar'] ?? false)
                                <label class="block">
                                    <div class="flex justify-between mb-1"><span>Largeur colonne latérale</span><strong>{{ $design['sidebar_width'] ?? 32 }}%</strong></div>
                                    <input type="range" min="24" max="40" step="1" wire:model.live="design.sidebar_width" class="w-full accent-[#2563eb]">
                                </label>
                            @endif
                        </div>
                    </div>

                    {{-- Display options --}}
                    <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Options d’affichage</h3>
                        <div class="flex flex-wrap gap-4 text-xs">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model.live="design.show_photo" class="rounded border-black/20 text-[#2563eb]">
                                <span>Afficher la photo</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model.live="design.show_icons" class="rounded border-black/20 text-[#2563eb]">
                                <span>Icônes SVG</span>
                            </label>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#374151] mb-1">Forme photo</label>
                                <select wire:model.live="design.photo_shape" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                    <option value="rounded">Arrondie</option>
                                    <option value="circle">Ronde</option>
                                    <option value="square">Carrée</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#374151] mb-1">Style compétences</label>
                                <select wire:model.live="design.skills_style" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                    <option value="pills">Badges (Pills)</option>
                                    <option value="bullet-list">Liste à puces (Sidebar)</option>
                                    <option value="grid-2">Grille 2 colonnes (détaillé)</option>
                                    <option value="bars">Barres de niveau</option>
                                    <option value="dots">Points (1-5)</option>
                                    <option value="ats-list">Texte pur ATS</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <div>
                                <label class="block text-[11px] font-semibold text-[#374151] mb-1">Liens &amp; réseaux</label>
                                <select wire:model.live="design.social_links_placement" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                    <option value="ribbon">Dans le bandeau de contact</option>
                                    <option value="icons-only">Icônes seules dans le bandeau</option>
                                    <option value="sidebar">Section dédiée dans la sidebar</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[#374151] mb-1">Style des tags</label>
                                <select wire:model.live="design.tags_style" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                    <option value="subtle">Épurés (gris perle)</option>
                                    <option value="pills">Badges couleur accent</option>
                                    <option value="text">Texte discret (séparés par ·)</option>
                                    <option value="hidden">Masquer les tags</option>
                                </select>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($activeTab === 'pro')
                    {{-- Sub-nav Outils Phase 2 --}}
                    <div class="grid grid-cols-4 gap-1 bg-white rounded-2xl p-1 border border-black/[0.06]">
                        @foreach (['ats' => 'ATS', 'letter' => 'Lettre', 'versions' => 'Versions', 'share' => 'Partage'] as $sk => $sl)
                            <button
                                type="button"
                                wire:click="setProSubTab('{{ $sk }}')"
                                class="py-1.5 rounded-xl text-[11px] font-semibold transition-colors cursor-pointer {{ $proSubTab === $sk ? 'bg-[#2563eb] text-white' : 'text-[#4b5563] hover:bg-[#f5f5e9]' }}"
                            >
                                {{ $sl }}
                            </button>
                        @endforeach
                    </div>

                    @if ($proFlash)
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-[11px] font-medium text-emerald-900">
                            {{ $proFlash }}
                        </div>
                    @endif

                    {{-- 1. ATS & JOB MATCHER --}}
                    @if ($proSubTab === 'ats')
                        <div class="rounded-2xl bg-[#0d1118] text-white p-4 flex items-center justify-between gap-4">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-white/60">Score Qualité ATS</div>
                                <div class="text-2xl font-extrabold tracking-tight mt-0.5">
                                    {{ $atsAnalysis['score'] }}<span class="text-sm font-semibold text-white/50">/100</span>
                                </div>
                                <div class="text-[11px] text-white/70 mt-0.5">
                                    {{ $atsAnalysis['grade'] }} · {{ $atsAnalysis['word_count'] }} mots · ~{{ $atsAnalysis['estimated_pages'] }}p
                                </div>
                            </div>
                            <span class="px-3 py-1.5 rounded-full text-[11px] font-bold {{ $atsAnalysis['score'] >= 80 ? 'bg-emerald-500/20 text-emerald-300' : ($atsAnalysis['score'] >= 55 ? 'bg-amber-500/20 text-amber-200' : 'bg-rose-500/20 text-rose-200') }}">
                                {{ $atsAnalysis['grade'] }}
                            </span>
                        </div>

                        <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Diagnostic détaillé</h3>
                            @foreach ($atsAnalysis['checks'] as $chk)
                                <div class="rounded-xl border p-2.5 {{ $chk['status'] === 'pass' ? 'bg-emerald-50/60 border-emerald-200/70' : ($chk['status'] === 'warn' ? 'bg-amber-50/60 border-amber-200/70' : 'bg-rose-50/60 border-rose-200/70') }}">
                                    <div class="flex items-center justify-between gap-2 text-xs font-semibold text-[#0d1118]">
                                        <span>{{ $chk['label'] }}</span>
                                        <span class="text-[11px]">{{ $chk['points'] }}/{{ $chk['max_points'] }}</span>
                                    </div>
                                    <p class="mt-0.5 text-[11px] text-[#4b5563]">{{ $chk['hint'] }}</p>
                                </div>
                            @endforeach
                        </div>

                        <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Matcher d’offre d’emploi</h3>
                                <p class="text-[10.5px] text-[#616161] mt-0.5">Collez l’annonce ci-dessous pour comparer vos mots-clés (FR/EN, 100 % local).</p>
                            </div>
                            <textarea
                                wire:model.live.debounce.500ms="atsTargetJob"
                                rows="5"
                                placeholder="Collez ici la description du poste visé..."
                                class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs focus:outline-none focus:border-[#2563eb]"
                            ></textarea>

                            @if ($atsAnalysis['job_match'])
                                @php $jm = $atsAnalysis['job_match']; @endphp
                                <div class="pt-2 space-y-3">
                                    <div>
                                        <div class="flex items-center justify-between text-xs font-bold mb-1">
                                            <span>Correspondance mots-clés</span>
                                            <span class="{{ $jm['match_percent'] >= 70 ? 'text-emerald-700' : 'text-amber-700' }}">{{ $jm['match_percent'] }}%</span>
                                        </div>
                                        <div class="h-2 rounded-full bg-black/10 overflow-hidden">
                                            <div class="h-full rounded-full {{ $jm['match_percent'] >= 70 ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ $jm['match_percent'] }}%"></div>
                                        </div>
                                    </div>

                                    @if (count($jm['missing_keywords']) > 0)
                                        <div>
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-rose-700 mb-1.5">À intégrer ({{ count($jm['missing_keywords']) }})</div>
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($jm['missing_keywords'] as $mk)
                                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-800 text-[10px] font-semibold">{{ $mk }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if (count($jm['matched_keywords']) > 0)
                                        <div>
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 mb-1.5">Présents dans le CV ({{ count($jm['matched_keywords']) }})</div>
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($jm['matched_keywords'] as $mk)
                                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-semibold">{{ $mk }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- 2. COVER LETTER --}}
                    @if ($proSubTab === 'letter')
                        <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Lettres assorties ({{ $coverLetters->count() }})</h3>
                                <button type="button" wire:click="createCoverLetter" class="px-3 py-1 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-[11px] font-semibold cursor-pointer">+ Nouvelle lettre</button>
                            </div>
                            @if ($coverLetters->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($coverLetters as $cl)
                                        <button type="button" wire:click="selectCoverLetter({{ $cl->id }})" class="px-3 py-1 rounded-full text-[11px] font-semibold border cursor-pointer {{ $activeLetterId === $cl->id ? 'bg-[#0d1118] text-white border-[#0d1118]' : 'bg-[#f7f7ed] text-[#0d1118] border-black/10' }}">
                                            {{ \Illuminate\Support\Str::limit($cl->title, 26) }}
                                        </button>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-[11px] text-[#616161]">Créez une lettre qui hérite automatiquement des couleurs, polices et coordonnées de ce CV.</p>
                            @endif
                        </div>

                        @if ($activeLetter)
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('cv.letter.pdf', ['resume' => $resume, 'letter' => $activeLetter]) }}" class="flex-1 text-center py-2 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-[11px] font-semibold transition-colors">PDF Lettre</a>
                                <a href="{{ route('cv.letter.pack-pdf', ['resume' => $resume, 'letter' => $activeLetter]) }}" class="flex-1 text-center py-2 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-[11px] font-semibold transition-colors">Pack PDF (CV + Lettre)</a>
                            </div>

                            <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#737373]">Édition en direct</span>
                                    <button type="button" wire:click="deleteCoverLetter({{ $activeLetter->id }})" wire:confirm="Supprimer cette lettre ?" class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">Supprimer</button>
                                </div>
                                <input type="text" wire:model.live.debounce.350ms="letterData.title" placeholder="Titre interne" class="w-full rounded-lg border border-black/15 px-3 py-1.5 text-xs font-semibold">
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" wire:model.live.debounce.350ms="letterData.recipient_company" placeholder="Entreprise" class="rounded-lg border border-black/15 px-2.5 py-1.5 text-xs">
                                    <input type="text" wire:model.live.debounce.350ms="letterData.recipient_name" placeholder="Destinataire" class="rounded-lg border border-black/15 px-2.5 py-1.5 text-xs">
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" wire:model.live.debounce.350ms="letterData.recipient_role" placeholder="Fonction" class="rounded-lg border border-black/15 px-2.5 py-1.5 text-xs">
                                    <input type="text" wire:model.live.debounce.350ms="letterData.location_date" placeholder="Ville, date" class="rounded-lg border border-black/15 px-2.5 py-1.5 text-xs">
                                </div>
                                <input type="text" wire:model.live.debounce.350ms="letterData.subject" placeholder="Objet" class="w-full rounded-lg border border-black/15 px-3 py-1.5 text-xs font-semibold">
                                <input type="text" wire:model.live.debounce.350ms="letterData.salutation" placeholder="Madame, Monsieur," class="w-full rounded-lg border border-black/15 px-3 py-1.5 text-xs">
                                <textarea wire:model.live.debounce.400ms="letterData.body" rows="8" placeholder="Séparez vos paragraphes par une ligne vide. **Gras** supporté." class="w-full rounded-lg border border-black/15 px-3 py-2 text-xs leading-relaxed"></textarea>
                                <input type="text" wire:model.live.debounce.350ms="letterData.closing" placeholder="Formule de politesse" class="w-full rounded-lg border border-black/15 px-3 py-1.5 text-xs">
                                <input type="text" wire:model.live.debounce.350ms="letterData.signature_name" placeholder="Signature" class="w-full rounded-lg border border-black/15 px-3 py-1.5 text-xs font-semibold">
                            </div>
                        @endif
                    @endif

                    {{-- 3. SNAPSHOTS & MASTER LIBRARY --}}
                    @if ($proSubTab === 'versions')
                        <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Sauvegarder une version</h3>
                            <div class="flex gap-2">
                                <input type="text" wire:model="snapshotLabel" placeholder="Ex. Avant refonte CMO" class="flex-1 rounded-xl border border-black/15 px-3 py-2 text-xs">
                                <button type="button" wire:click="createSnapshot" class="px-4 py-2 rounded-xl bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold cursor-pointer shrink-0">Créer</button>
                            </div>
                            <div class="space-y-2 max-h-60 overflow-y-auto">
                                @forelse ($snapshots as $snap)
                                    <div class="rounded-xl bg-[#f7f7ed] border border-black/[0.06] p-3 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-[#0d1118] truncate">{{ $snap->label }}</div>
                                            <div class="text-[10px] text-[#616161]">{{ $snap->created_at->format('d/m/Y H:i') }} · {{ $snap->summaryLabel() }}</div>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <button type="button" wire:click="restoreSnapshot({{ $snap->id }})" wire:confirm="Restaurer cette version ? Une sauvegarde actuelle sera créée automatiquement." class="px-2.5 py-1 rounded-full bg-white hover:bg-[#2563eb] hover:text-white text-[10px] font-semibold text-[#0d1118] cursor-pointer">Restaurer</button>
                                            <button type="button" wire:click="deleteSnapshot({{ $snap->id }})" class="px-1.5 text-rose-600 font-bold text-xs cursor-pointer">×</button>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-[11px] text-[#737373]">Aucune version enregistrée pour ce CV.</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Bibliothèque CV Maître</h3>
                            @if ($masterResumes->isEmpty())
                                <p class="text-[11px] text-[#737373]">Cochez <strong>« CV Maître »</strong> dans l’onglet Identité d’un de vos CV pour pouvoir picorer ses blocs ici.</p>
                            @else
                                <select wire:model.live="selectedMasterResumeId" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                    @foreach ($masterResumes as $mr)
                                        <option value="{{ $mr->id }}">{{ $mr->title }} ({{ strtoupper($mr->locale) }})</option>
                                    @endforeach
                                </select>
                                @if ($selectedMaster)
                                    <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                                        @foreach ($selectedMaster->resolvedSections() as $msec)
                                            <div class="rounded-xl border border-black/[0.07] p-2.5 bg-[#f7f7ed]/70 space-y-1.5">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-xs font-bold text-[#0d1118]">{{ $msec['title'] }}</span>
                                                    <button type="button" wire:click="importSectionFromMaster({{ $selectedMaster->id }}, '{{ $msec['id'] }}')" class="px-2 py-0.5 rounded-full bg-white hover:bg-[#2563eb] hover:text-white text-[10px] font-semibold text-[#2563eb] cursor-pointer">+ Tout</button>
                                                </div>
                                                @foreach ($msec['items'] ?? [] as $mit)
                                                    @php $label = $mit['role'] ?? $mit['degree'] ?? $mit['name'] ?? $mit['title'] ?? $mit['category'] ?? $mit['label'] ?? 'Élément'; @endphp
                                                    <div class="flex items-center justify-between gap-2 text-[11px] bg-white rounded-lg px-2 py-1">
                                                        <span class="truncate text-[#374151]">{{ $label }}</span>
                                                        <button type="button" wire:click="importItemFromMaster({{ $selectedMaster->id }}, '{{ $msec['type'] }}', '{{ $mit['id'] }}')" class="text-[#2563eb] font-bold shrink-0 cursor-pointer">+</button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                        </div>
                    @endif

                    {{-- 4. PRIVATE SHARE LINKS & RECRUITER JOURNEY TRACKING --}}
                    @if ($proSubTab === 'share')
                        {{-- Create quick expiring share link (1-click, no password) --}}
                        <div class="rounded-2xl bg-white border border-black/[0.06] p-4 space-y-3">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Nouveau lien de partage</h3>
                                <p class="text-[10.5px] text-[#616161]">Sans connexion ni mot de passe · Affiche le PDF officiel sur le site et suit les visites.</p>
                            </div>

                            <input type="text" wire:model="newLinkLabel" placeholder="Nom du lien (optionnel, ex. Recruteur Mixxit)" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs font-medium">
                            @error('newLinkLabel') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror

                            <div>
                                <select wire:model.live="newLinkExpiryPreset" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                    <option value="7">Expire dans 7 jours</option>
                                    <option value="14">Expire dans 14 jours</option>
                                    <option value="30">Expire dans 30 jours</option>
                                    <option value="custom">Date personnalisée</option>
                                    <option value="never">Sans expiration</option>
                                </select>
                            </div>
                            @if ($newLinkExpiryPreset === 'custom')
                                <input type="datetime-local" wire:model="newLinkCustomExpiry" class="w-full rounded-xl border border-black/15 px-3 py-1.5 text-xs">
                                @error('newLinkCustomExpiry') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                            @endif

                            <details class="rounded-xl bg-[#f7f7ed] border border-black/[0.06] px-3 py-2">
                                <summary class="text-[11px] font-semibold text-[#374151] cursor-pointer select-none">
                                    Personnaliser le message et les options (optionnel)
                                </summary>
                                <div class="mt-3 space-y-2.5">
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="text" wire:model="newLinkRecipientName" placeholder="Destinataire (opt.)" class="rounded-xl bg-white border border-black/15 px-3 py-1.5 text-xs">
                                        <input type="text" wire:model="newLinkRecipientCompany" placeholder="Entreprise (opt.)" class="rounded-xl bg-white border border-black/15 px-3 py-1.5 text-xs">
                                    </div>

                                    <div>
                                        <label class="block text-[10.5px] font-semibold text-[#4b5563] mb-1">Message d’accueil (pré-rempli par défaut)</label>
                                        <textarea wire:model="newLinkWelcomeNote" rows="3" placeholder="Message affiché au-dessus du CV PDF" class="w-full rounded-xl bg-white border border-black/15 px-3 py-1.5 text-xs leading-relaxed"></textarea>
                                    </div>

                                    <div class="space-y-2 text-[11px] text-[#374151] pt-1">
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" wire:model="newLinkAllowDownload" class="rounded border-black/20 text-[#2563eb]">
                                            <span>Autoriser le téléchargement PDF</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" wire:model="newLinkShowPortfolioBridge" class="rounded border-black/20 text-[#2563eb]">
                                            <span>Afficher mes études de cas en bas de page</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" wire:model="newLinkIncludeCoverLetter" class="rounded border-black/20 text-[#2563eb]">
                                            <span>Joindre ma lettre de motivation (Pack PDF)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" wire:model="newLinkNotifyOnOpen" class="rounded border-black/20 text-[#2563eb]">
                                            <span>Recevoir un email à la première ouverture</span>
                                        </label>
                                    </div>
                                </div>
                            </details>

                            <button type="button" wire:click="createShareLink" class="w-full py-2.5 rounded-xl bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-bold transition-colors cursor-pointer">
                                + Générer le lien de partage
                            </button>
                        </div>

                        {{-- Existing named links & journeys --}}
                        <div class="space-y-2.5">
                            @forelse ($shareLinks as $sl)
                                @php
                                    $slUrl = $sl->publicUrl();
                                    $slStatus = $sl->statusLabel();
                                    $slBadge = $slStatus === 'Actif' ? 'bg-emerald-100 text-emerald-800' : ($slStatus === 'Expiré' ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-800');
                                    $isExpanded = $expandedShareLinkId === $sl->id;
                                @endphp
                                <div wire:key="sl-{{ $sl->id }}" class="rounded-2xl bg-white border border-black/[0.06] p-3.5 space-y-2.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-[#0d1118] truncate">{{ $sl->label }}</div>
                                            <div class="text-[10.5px] text-[#616161]">
                                                @if ($sl->recipient_name || $sl->recipient_company)
                                                    {{ implode(' · ', array_filter([$sl->recipient_name, $sl->recipient_company])) }} ·
                                                @endif
                                                {{ $sl->expires_at ? 'Exp. '.$sl->expires_at->format('d/m/Y') : 'Sans expiration' }}
                                            </div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $slBadge }}">{{ $slStatus }}</span>
                                    </div>

                                    <div class="flex gap-1.5" x-data="{ copied: false }">
                                        <input type="text" readonly value="{{ $slUrl }}" class="flex-1 rounded-lg bg-[#f5f5e9] border border-black/10 px-2.5 py-1.5 text-[10.5px] font-mono">
                                        <button type="button" @click="navigator.clipboard?.writeText(@js($slUrl)); copied = true; setTimeout(() => copied = false, 1800)" class="px-2.5 py-1.5 rounded-lg bg-[#0d1118] text-white text-[10.5px] font-semibold cursor-pointer shrink-0" x-text="copied ? 'Copié' : 'Copier'"></button>
                                    </div>

                                    <div class="grid grid-cols-3 gap-1.5 text-center">
                                        <div class="rounded-lg bg-[#f7f7ed] py-1.5">
                                            <div class="text-sm font-extrabold text-[#0d1118]">{{ $sl->views_count }}</div>
                                            <div class="text-[9.5px] font-semibold text-[#616161]">Vues CV</div>
                                        </div>
                                        <div class="rounded-lg bg-[#f7f7ed] py-1.5">
                                            <div class="text-sm font-extrabold text-[#0d1118]">{{ $sl->downloads_count }}</div>
                                            <div class="text-[9.5px] font-semibold text-[#616161]">PDF</div>
                                        </div>
                                        <div class="rounded-lg bg-[#f7f7ed] py-1.5">
                                            <div class="text-sm font-extrabold text-[#2563eb]">{{ $sl->site_visits_count }}</div>
                                            <div class="text-[9.5px] font-semibold text-[#616161]">Pages site</div>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[10.5px]">
                                        <button type="button" wire:click="toggleShareLinkTimeline({{ $sl->id }})" class="font-semibold text-[#2563eb] hover:underline cursor-pointer">
                                            {{ $isExpanded ? 'Masquer' : 'Voir' }} le parcours ({{ $sl->events->count() }})
                                        </button>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ $slUrl }}" target="_blank" rel="noopener" class="text-[#374151] hover:text-[#0d1118] font-semibold">Ouvrir</a>
                                            <button type="button" wire:click="toggleShareLinkActive({{ $sl->id }})" class="font-semibold {{ $sl->is_active ? 'text-amber-700' : 'text-emerald-700' }} cursor-pointer">
                                                {{ $sl->is_active ? 'Révoquer' : 'Réactiver' }}
                                            </button>
                                            <button type="button" wire:click="deleteShareLink({{ $sl->id }})" wire:confirm="Supprimer ce lien et son historique ?" class="text-rose-600 font-semibold cursor-pointer">Suppr.</button>
                                        </div>
                                    </div>

                                    @if ($isExpanded)
                                        <div class="pt-2 border-t border-black/[0.06] space-y-1.5 max-h-56 overflow-y-auto">
                                            @forelse ($sl->events as $ev)
                                                <div class="rounded-lg bg-[#f7f7ed] px-2.5 py-1.5 text-[10.5px] flex items-start justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <span class="inline-block px-1.5 py-0.5 rounded font-bold text-[9.5px] {{ $ev->badgeClass() }}">{{ $ev->eventLabel() }}</span>
                                                        @if ($ev->page_title)
                                                            <div class="text-[#1f2937] font-medium mt-0.5 truncate">{{ $ev->page_title }}</div>
                                                        @endif
                                                        <div class="text-[#737373] text-[9.5px]">{{ $ev->device_type }} · {{ $ev->browser }}</div>
                                                    </div>
                                                    <span class="text-[9.5px] text-[#616161] whitespace-nowrap shrink-0">{{ $ev->created_at?->format('d/m H:i') }}</span>
                                                </div>
                                            @empty
                                                <p class="text-[10.5px] text-[#737373]">Aucune activité enregistrée sur ce lien pour le moment.</p>
                                            @endforelse
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="rounded-2xl bg-[#f7f7ed] border border-dashed border-black/15 p-4 text-center text-[11px] text-[#616161]">
                                    Créez un lien nominatif pour savoir exactement quand un recruteur ouvre votre CV, télécharge le PDF et visite vos études de cas.
                                </div>
                            @endforelse
                        </div>

                        {{-- Legacy quick generic link --}}
                        <details class="rounded-2xl bg-white border border-black/[0.06] p-4">
                            <summary class="text-[11px] font-bold uppercase tracking-wider text-[#616161] cursor-pointer">Lien rapide générique (unique)</summary>
                            <div class="mt-3 space-y-3">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <div class="text-xs font-semibold text-[#0d1118]">Activer le lien générique</div>
                                        <p class="text-[10.5px] text-[#616161]">Désactivé par défaut · Strictement noindex</p>
                                    </div>
                                    <input type="checkbox" wire:model.live="shareEnabled" class="size-4 rounded border-black/20 text-[#2563eb] cursor-pointer">
                                </div>

                                @if ($shareEnabled && $resume->share_token)
                                    @php $shareUrl = route('cv.share.show', ['token' => $resume->share_token]); @endphp
                                    <div class="space-y-2" x-data="{ copied: false }">
                                        <div class="flex gap-1.5">
                                            <input type="text" readonly value="{{ $shareUrl }}" class="flex-1 rounded-xl bg-[#f5f5e9] border border-black/10 px-3 py-2 text-[11px] font-mono">
                                            <button type="button" @click="navigator.clipboard?.writeText(@js($shareUrl)); copied = true; setTimeout(() => copied = false, 2000)" class="px-3 py-2 rounded-xl bg-[#0d1118] text-white text-[11px] font-semibold cursor-pointer shrink-0" x-text="copied ? 'Copié' : 'Copier'"></button>
                                        </div>
                                        <div class="flex items-center justify-between text-[11px]">
                                            <a href="{{ $shareUrl }}" target="_blank" rel="noopener" class="text-[#2563eb] font-semibold hover:underline">Ouvrir le lien</a>
                                            <button type="button" wire:click="regenerateShareToken" wire:confirm="Régénérer le lien invalidera l’ancienne URL. Continuer ?" class="text-[#616161] hover:text-rose-600 cursor-pointer">Régénérer le token</button>
                                        </div>
                                    </div>

                                    <label class="inline-flex items-center gap-2 text-xs text-[#374151] cursor-pointer">
                                        <input type="checkbox" wire:model.live="shareAllowDownload" class="rounded border-black/20 text-[#2563eb]">
                                        <span>Autoriser le téléchargement PDF</span>
                                    </label>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-[#374151] mb-1">Expiration (optionnel)</label>
                                        <input type="datetime-local" wire:model.live="shareExpiresAt" class="w-full rounded-xl border border-black/15 px-3 py-2 text-xs">
                                    </div>

                                    <div class="pt-2 border-t border-black/[0.06] space-y-2">
                                        <div class="flex items-center justify-between text-[11px]">
                                            <span class="font-semibold text-[#374151]">Mot de passe</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ filled($resume->share_password_hash) ? 'bg-emerald-100 text-emerald-800' : 'bg-black/5 text-[#616161]' }}">
                                                {{ filled($resume->share_password_hash) ? 'Actif' : 'Aucun' }}
                                            </span>
                                        </div>
                                        <div class="flex gap-1.5">
                                            <input type="password" wire:model="sharePasswordInput" placeholder="Nouveau mot de passe (min 4)" class="flex-1 rounded-xl border border-black/15 px-3 py-1.5 text-xs">
                                            <button type="button" wire:click="setSharePassword" class="px-3 py-1.5 rounded-xl bg-[#2563eb] text-white text-[11px] font-semibold cursor-pointer">Définir</button>
                                        </div>
                                        @error('sharePasswordInput') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                        @if (filled($resume->share_password_hash))
                                            <button type="button" wire:click="clearSharePassword" class="text-[11px] text-rose-600 font-semibold hover:underline cursor-pointer">Retirer le mot de passe</button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </details>
                    @endif
                @endif
            </div>
        </aside>

        {{-- RIGHT: Live A4/Letter Paper Preview --}}
        <main class="flex-1 min-w-0 overflow-auto p-4 sm:p-8 flex flex-col items-center bg-[#dcdcd0]" :class="mobilePane === 'preview' ? 'flex' : 'hidden lg:flex'">
            @if ($activeLetter)
                <div class="mb-4 inline-flex items-center gap-1 rounded-full bg-[#0d1118]/90 p-1 text-[11px] font-semibold shadow-md">
                    <button type="button" wire:click="setPreviewMode('cv')" class="px-3.5 py-1 rounded-full cursor-pointer transition-colors {{ $previewMode === 'cv' ? 'bg-white text-[#0d1118]' : 'text-white/75 hover:text-white' }}">
                        Aperçu CV
                    </button>
                    <button type="button" wire:click="setPreviewMode('letter')" class="px-3.5 py-1 rounded-full cursor-pointer transition-colors {{ $previewMode === 'letter' ? 'bg-white text-[#0d1118]' : 'text-white/75 hover:text-white' }}">
                        Aperçu Lettre
                    </button>
                </div>
            @endif

            <div
                class="origin-top transition-transform duration-150 relative"
                :style="'transform: scale(' + zoom + '); margin-bottom: -' + Math.round((1 - zoom) * 40) + '%;'"
                x-ref="sheetWrap"
            >
                <div class="shadow-[0_20px_60px_rgba(13,17,24,0.22)] relative">
                    @if ($previewMode === 'letter' && $activeLetter)
                        @include('cv.partials.cover-letter-preview', [
                            'basics' => $basics,
                            'design' => $normalizedDesign,
                            'letterData' => $letterData,
                            'schema' => $schema,
                        ])
                    @else
                        @include('cv.partials.document', [
                            'basics' => $basics,
                            'sections' => $sections,
                            'design' => $normalizedDesign,
                            'locale' => $locale,
                            'template' => $template,
                            'photoUrl' => $photoUrl,
                            'schema' => $schema,
                        ])
                    @endif

                    {{-- Live Page Break Marker (Page 1 -> Page 2) --}}
                    <template x-if="pageCount > 1">
                        <div
                            class="pointer-events-none absolute inset-x-0 border-t-2 border-dashed border-amber-500/80 flex justify-end pr-3"
                            :style="'top: ' + pageHeightPx + 'px;'"
                        >
                            <span class="-mt-3 px-2 py-0.5 rounded bg-amber-500 text-white text-[10px] font-bold uppercase tracking-wider shadow">
                                Fin Page 1
                            </span>
                        </div>
                    </template>
                </div>
            </div>
        </main>
    </div>
</div>
