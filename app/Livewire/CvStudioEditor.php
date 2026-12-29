<?php

namespace App\Livewire;

use App\Models\CaseStudy;
use App\Models\Resume;
use App\Services\Cv\CvPdfExportService;
use App\Services\Cv\CvSchemaService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class CvStudioEditor extends Component
{
    use WithFileUploads;

    public Resume $resume;

    public string $title = '';
    public string $locale = 'fr';
    public string $template = 'executive';
    public bool $isMaster = false;

    /** @var array<string, mixed> */
    public array $basics = [];

    /** @var array<int, array<string, mixed>> */
    public array $sections = [];

    /** @var array<string, mixed> */
    public array $design = [];

    public string $activeTab = 'identity';
    public ?string $openSectionId = null;
    public $photoUpload = null;
    public ?string $savedAt = null;
    public bool $serverPdfAvailable = false;
    public string $activePdfDriver = 'print';
    public int $photoVersion = 1;

    public bool $showCaseStudyPicker = false;
    /** @var array<int, int|string> */
    public array $selectedCaseStudyIds = [];

    public function mount(Resume $resume, CvSchemaService $schema, CvPdfExportService $pdfService): void
    {
        Gate::authorize('update', $resume);

        $this->resume = $resume;
        $this->title = $resume->title;
        $this->locale = array_key_exists($resume->locale, $schema->locales()) ? $resume->locale : 'fr';
        $this->template = $schema->templateExists($resume->template) ? $resume->template : 'executive';
        $this->isMaster = (bool) $resume->is_master;
        $this->basics = $schema->normalizeBasics((array) ($resume->basics ?? []));
        $this->sections = $schema->normalizeSections((array) ($resume->sections ?? []), $this->locale);
        $this->design = $schema->normalizeDesign((array) ($resume->design ?? []), $this->template);
        $this->openSectionId = $this->sections[0]['id'] ?? null;
        $this->savedAt = $resume->updated_at?->format('H:i:s');
        $this->activePdfDriver = $pdfService->activeDriver();
        $this->serverPdfAvailable = $pdfService->canGenerateServerPdf();
    }

    public function updated(string $property): void
    {
        $uiOnly = ['activeTab', 'openSectionId', 'photoUpload', 'showCaseStudyPicker', 'selectedCaseStudyIds', 'photoVersion'];
        foreach ($uiOnly as $prefix) {
            if ($property === $prefix || str_starts_with($property, $prefix.'.')) {
                return;
            }
        }

        $this->persist();
    }

    public function updatedPhotoUpload(): void
    {
        Gate::authorize('update', $this->resume);

        $this->validate([
            'photoUpload' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $this->resume->deletePhotoFile();

        $path = $this->photoUpload->store('cv-photos/'.$this->resume->user_id, 'local');
        $this->resume->forceFill(['photo_path' => $path])->save();
        $this->resume->refresh();
        $this->photoUpload = null;
        $this->photoVersion++;
        $this->design['show_photo'] = true;
        $this->persist();
    }

    public function removePhoto(): void
    {
        Gate::authorize('update', $this->resume);

        $this->resume->deletePhotoFile();
        $this->resume->forceFill(['photo_path' => null])->save();
        $this->resume->refresh();
        $this->photoVersion++;
        $this->savedAt = now()->format('H:i:s');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['identity', 'content', 'templates', 'layout'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function toggleOpenSection(string $sectionId): void
    {
        $this->openSectionId = $this->openSectionId === $sectionId ? null : $sectionId;
    }

    public function addSocialLink(): void
    {
        $this->basics['links'][] = [
            'label' => 'LinkedIn',
            'url' => '',
            'platform' => 'linkedin',
        ];
        $this->persist();
    }

    public function removeSocialLink(int $index): void
    {
        if (isset($this->basics['links'][$index])) {
            unset($this->basics['links'][$index]);
            $this->basics['links'] = array_values($this->basics['links']);
            $this->persist();
        }
    }

    public function addKpi(): void
    {
        if (count($this->basics['kpis'] ?? []) >= 6) {
            return;
        }

        $this->basics['kpis'][] = [
            'value' => '',
            'label' => '',
        ];
        $this->persist();
    }

    public function removeKpi(int $index): void
    {
        if (isset($this->basics['kpis'][$index])) {
            unset($this->basics['kpis'][$index]);
            $this->basics['kpis'] = array_values($this->basics['kpis']);
            $this->persist();
        }
    }

    public function addSection(string $type): void
    {
        $schema = app(CvSchemaService::class);
        $types = $schema->sectionTypes();
        if (! array_key_exists($type, $types)) {
            return;
        }

        $id = Str::uuid()->toString();
        $items = $type === 'summary' ? [] : [$schema->defaultItemForSection($type)];

        $this->sections[] = [
            'id' => $id,
            'type' => $type,
            'title' => $schema->defaultSectionTitle($type, $this->locale),
            'enabled' => true,
            'column' => $types[$type]['default_column'] ?? 'main',
            'content' => '',
            'items' => $items,
        ];

        $this->openSectionId = $id;
        $this->activeTab = 'content';
        $this->persist();
    }

    public function removeSection(string $sectionId): void
    {
        $this->sections = array_values(array_filter(
            $this->sections,
            fn (array $s): bool => $s['id'] !== $sectionId
        ));

        if ($this->openSectionId === $sectionId) {
            $this->openSectionId = $this->sections[0]['id'] ?? null;
        }

        $this->persist();
    }

    public function toggleSection(string $sectionId): void
    {
        foreach ($this->sections as &$section) {
            if ($section['id'] === $sectionId) {
                $section['enabled'] = ! (bool) ($section['enabled'] ?? true);
                break;
            }
        }
        unset($section);
        $this->persist();
    }

    public function toggleSectionPageBreak(string $sectionId): void
    {
        foreach ($this->sections as &$section) {
            if ($section['id'] === $sectionId) {
                $section['page_break_before'] = ! (bool) ($section['page_break_before'] ?? false);
                break;
            }
        }
        unset($section);
        $this->persist();
    }

    public function setSectionColumn(string $sectionId, string $column): void
    {
        $target = $column === 'sidebar' ? 'sidebar' : 'main';
        foreach ($this->sections as &$section) {
            if ($section['id'] === $sectionId) {
                $section['column'] = $target;
                break;
            }
        }
        unset($section);
        $this->persist();
    }

    public function moveSection(string $sectionId, string $direction): void
    {
        $idx = $this->findSectionIndex($sectionId);
        if ($idx === null) {
            return;
        }

        $swap = $direction === 'up' ? $idx - 1 : $idx + 1;
        if (! isset($this->sections[$swap])) {
            return;
        }

        $tmp = $this->sections[$idx];
        $this->sections[$idx] = $this->sections[$swap];
        $this->sections[$swap] = $tmp;
        $this->persist();
    }

    /**
     * @param  array<int, string>  $orderedIds
     */
    public function reorderSections(array $orderedIds): void
    {
        $byId = [];
        foreach ($this->sections as $section) {
            $byId[$section['id']] = $section;
        }

        $reordered = [];
        foreach ($orderedIds as $id) {
            if (isset($byId[$id])) {
                $reordered[] = $byId[$id];
                unset($byId[$id]);
            }
        }

        foreach ($byId as $remaining) {
            $reordered[] = $remaining;
        }

        $this->sections = array_values($reordered);
        $this->persist();
    }

    public function addItem(string $sectionId): void
    {
        $schema = app(CvSchemaService::class);
        $idx = $this->findSectionIndex($sectionId);
        if ($idx === null) {
            return;
        }

        $type = $this->sections[$idx]['type'];
        $this->sections[$idx]['items'][] = $schema->defaultItemForSection($type);
        $this->openSectionId = $sectionId;
        $this->persist();
    }

    public function duplicateItem(string $sectionId, string $itemId): void
    {
        $idx = $this->findSectionIndex($sectionId);
        if ($idx === null) {
            return;
        }

        foreach ($this->sections[$idx]['items'] as $i => $item) {
            if ($item['id'] === $itemId) {
                $clone = $item;
                $clone['id'] = Str::uuid()->toString();
                array_splice($this->sections[$idx]['items'], $i + 1, 0, [$clone]);
                $this->persist();

                return;
            }
        }
    }

    public function removeItem(string $sectionId, string $itemId): void
    {
        $idx = $this->findSectionIndex($sectionId);
        if ($idx === null) {
            return;
        }

        $this->sections[$idx]['items'] = array_values(array_filter(
            $this->sections[$idx]['items'],
            fn (array $it): bool => $it['id'] !== $itemId
        ));
        $this->persist();
    }

    public function toggleItem(string $sectionId, string $itemId): void
    {
        $idx = $this->findSectionIndex($sectionId);
        if ($idx === null) {
            return;
        }

        foreach ($this->sections[$idx]['items'] as &$item) {
            if ($item['id'] === $itemId) {
                $item['enabled'] = ! (bool) ($item['enabled'] ?? true);
                break;
            }
        }
        unset($item);
        $this->persist();
    }

    public function moveItem(string $sectionId, string $itemId, string $direction): void
    {
        $idx = $this->findSectionIndex($sectionId);
        if ($idx === null) {
            return;
        }

        $items = $this->sections[$idx]['items'];
        $itemIdx = null;
        foreach ($items as $i => $it) {
            if ($it['id'] === $itemId) {
                $itemIdx = $i;
                break;
            }
        }

        if ($itemIdx === null) {
            return;
        }

        $swap = $direction === 'up' ? $itemIdx - 1 : $itemIdx + 1;
        if (! isset($items[$swap])) {
            return;
        }

        $tmp = $items[$itemIdx];
        $items[$itemIdx] = $items[$swap];
        $items[$swap] = $tmp;
        $this->sections[$idx]['items'] = array_values($items);
        $this->persist();
    }

    public function selectTemplate(string $templateKey): void
    {
        $schema = app(CvSchemaService::class);
        if (! $schema->templateExists($templateKey)) {
            return;
        }

        $this->template = $templateKey;
        $tplDefaults = $schema->templateMeta($templateKey)['default_design'] ?? [];

        foreach ($tplDefaults as $k => $v) {
            if (in_array($k, [
                'primary_color', 'accent_color', 'sidebar_bg', 'font_pairing',
                'skills_style', 'photo_shape', 'sidebar_width',
                'divider_style', 'section_gap', 'item_gap', 'show_photo', 'show_icons',
            ], true)) {
                $this->design[$k] = $v;
            }
        }

        $this->persist();
    }

    public function applyPalette(string $paletteKey): void
    {
        $palettes = app(CvSchemaService::class)->colorPalettes();
        if (! isset($palettes[$paletteKey])) {
            return;
        }

        $p = $palettes[$paletteKey];
        $this->design['primary_color'] = $p['primary'];
        $this->design['accent_color'] = $p['accent'];
        $this->design['sidebar_bg'] = $p['sidebar_bg'];
        $this->persist();
    }

    public function applyDensity(string $density): void
    {
        $this->design['density'] = match ($density) {
            'compact' => 'compact',
            'airy' => 'airy',
            default => 'balanced',
        };

        if ($density === 'compact') {
            $this->design['font_size_scale'] = 93;
            $this->design['line_height'] = 1.32;
            $this->design['margin_mm'] = 10;
            $this->design['section_gap'] = 14;
            $this->design['item_gap'] = 8;
        } elseif ($density === 'airy') {
            $this->design['font_size_scale'] = 104;
            $this->design['line_height'] = 1.54;
            $this->design['margin_mm'] = 16;
            $this->design['section_gap'] = 26;
            $this->design['item_gap'] = 15;
        } else {
            $this->design['font_size_scale'] = 100;
            $this->design['line_height'] = 1.45;
            $this->design['margin_mm'] = 13;
            $this->design['section_gap'] = 20;
            $this->design['item_gap'] = 12;
        }

        $this->persist();
    }

    public function openCaseStudyImporter(): void
    {
        abort_unless((bool) auth()->user()?->is_admin, 403);
        $this->selectedCaseStudyIds = [];
        $this->showCaseStudyPicker = true;
    }

    public function importCaseStudies(): void
    {
        abort_unless((bool) auth()->user()?->is_admin, 403);

        $ids = array_map('intval', array_filter($this->selectedCaseStudyIds));
        if (empty($ids)) {
            $this->showCaseStudyPicker = false;

            return;
        }

        $schema = app(CvSchemaService::class);
        $studies = CaseStudy::whereIn('id', $ids)->get();

        $projectsIdx = null;
        foreach ($this->sections as $i => $s) {
            if ($s['type'] === 'projects') {
                $projectsIdx = $i;
                break;
            }
        }

        if ($projectsIdx === null) {
            $id = Str::uuid()->toString();
            $this->sections[] = [
                'id' => $id,
                'type' => 'projects',
                'title' => $schema->defaultSectionTitle('projects', $this->locale),
                'enabled' => true,
                'column' => 'main',
                'content' => '',
                'items' => [],
            ];
            $projectsIdx = count($this->sections) - 1;
        }

        foreach ($studies as $study) {
            $this->sections[$projectsIdx]['items'][] = $schema->caseStudyToProjectItem($study);
        }

        $this->openSectionId = $this->sections[$projectsIdx]['id'];
        $this->showCaseStudyPicker = false;
        $this->selectedCaseStudyIds = [];
        $this->activeTab = 'content';
        $this->persist();
    }

    public function persist(): void
    {
        Gate::authorize('update', $this->resume);

        $schema = app(CvSchemaService::class);
        $this->locale = array_key_exists($this->locale, $schema->locales()) ? $this->locale : 'fr';
        $this->template = $schema->templateExists($this->template) ? $this->template : 'executive';
        $this->title = Str::limit(trim($this->title) !== '' ? trim($this->title) : 'Mon CV', 180, '');

        $normalizedBasics = $schema->normalizeBasics($this->basics);
        $normalizedSections = $schema->normalizeSections($this->sections, $this->locale);
        $normalizedDesign = $schema->normalizeDesign($this->design, $this->template);

        $this->basics = $normalizedBasics;
        $this->sections = $normalizedSections;
        $this->design = $normalizedDesign;

        $this->resume->update([
            'title' => $this->title,
            'locale' => $this->locale,
            'template' => $this->template,
            'is_master' => $this->isMaster,
            'basics' => $normalizedBasics,
            'sections' => $normalizedSections,
            'design' => $normalizedDesign,
        ]);

        $this->savedAt = now()->format('H:i:s');
    }

    private function findSectionIndex(string $sectionId): ?int
    {
        foreach ($this->sections as $i => $section) {
            if ($section['id'] === $sectionId) {
                return $i;
            }
        }

        return null;
    }

    public function render(CvSchemaService $schema)
    {
        $hasPhoto = $this->resume->hasValidPhotoPath() && Storage::disk('local')->exists($this->resume->photo_path);
        $photoUrl = $hasPhoto ? route('cv.photo', ['resume' => $this->resume, 'v' => $this->photoVersion]) : null;
        $caseStudies = auth()->user()?->is_admin ? CaseStudy::orderBy('sort_order')->orderByDesc('published_at')->get(['id', 'client_name', 'title', 'category', 'timeline']) : collect();
        $activeTemplateMeta = $schema->templateMeta($this->template);
        $normalizedDesign = $schema->normalizeDesign($this->design, $this->template);
        $fontPairing = $schema->fontPairings()[$normalizedDesign['font_pairing']] ?? $schema->fontPairings()['jakarta-jakarta'];

        return view('livewire.cv-studio-editor', [
            'schema' => $schema,
            'templates' => $schema->templates(),
            'activeTemplateMeta' => $activeTemplateMeta,
            'sectionTypes' => $schema->sectionTypes(),
            'locales' => $schema->locales(),
            'palettes' => $schema->colorPalettes(),
            'fontPairings' => $schema->fontPairings(),
            'fontPairing' => $fontPairing,
            'normalizedDesign' => $normalizedDesign,
            'photoUrl' => $photoUrl,
            'caseStudies' => $caseStudies,
        ]);
    }
}
