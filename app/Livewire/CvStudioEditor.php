<?php

namespace App\Livewire;

use App\Models\CaseStudy;
use App\Models\Resume;
use App\Models\ResumeCoverLetter;
use App\Models\ResumeShareLink;
use App\Models\ResumeSnapshot;
use App\Services\Cv\CvAtsAnalyzerService;
use App\Services\Cv\CvPdfExportService;
use App\Services\Cv\CvSchemaService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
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
    public string $proSubTab = 'ats';
    public string $previewMode = 'cv'; // cv | letter
    public ?string $openSectionId = null;
    public $photoUpload = null;
    public ?string $savedAt = null;
    public bool $serverPdfAvailable = false;
    public string $activePdfDriver = 'print';
    public int $photoVersion = 1;

    public bool $showCaseStudyPicker = false;
    /** @var array<int, int|string> */
    public array $selectedCaseStudyIds = [];

    // Phase 2: ATS Matcher
    public string $atsTargetJob = '';

    // Phase 2: Cover Letter
    public ?int $activeLetterId = null;
    /** @var array<string, mixed> */
    public array $letterData = [];

    // Phase 2: Snapshots & Master Library
    public string $snapshotLabel = '';
    public ?int $selectedMasterResumeId = null;
    public ?string $proFlash = null;

    // Phase 2: Private Share Link
    public bool $shareEnabled = false;
    public bool $shareAllowDownload = true;
    public ?string $shareExpiresAt = null;
    public string $sharePasswordInput = '';

    // Named Recruiter Share Links & Journey Tracking
    public string $newLinkLabel = '';
    public string $newLinkRecipientName = '';
    public string $newLinkRecipientCompany = '';
    public string $newLinkExpiryPreset = '14'; // 7 | 14 | 30 | custom | never
    public ?string $newLinkCustomExpiry = null;
    public string $newLinkPassword = '';
    public string $newLinkWelcomeNote = '';
    public bool $newLinkAllowDownload = true;
    public bool $newLinkIncludeCoverLetter = false;
    public bool $newLinkShowPortfolioBridge = true;
    public bool $newLinkNotifyOnOpen = false;
    public ?int $expandedShareLinkId = null;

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

        // Phase 2 state
        $this->atsTargetJob = (string) ($resume->ats_target_job ?? '');
        $this->shareEnabled = (bool) $resume->share_enabled;
        $this->shareAllowDownload = (bool) $resume->share_allow_download;
        $this->shareExpiresAt = $resume->share_expires_at?->format('Y-m-d\TH:i');

        $firstLetter = $resume->coverLetters()->first();
        if ($firstLetter) {
            $this->loadLetterIntoState($firstLetter);
        }

        $firstMaster = Resume::where('user_id', $resume->user_id)
            ->where('is_master', true)
            ->whereKeyNot($resume->id)
            ->first();
        $this->selectedMasterResumeId = $firstMaster?->id;
        $this->newLinkWelcomeNote = ResumeShareLink::defaultWelcomeMessage($this->locale);
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'letterData.')) {
            $this->saveCoverLetter();

            return;
        }

        if (in_array($property, ['shareEnabled', 'shareAllowDownload', 'shareExpiresAt'], true)) {
            $this->saveShareSettings();

            return;
        }

        if ($property === 'atsTargetJob') {
            Gate::authorize('update', $this->resume);
            $this->resume->forceFill(['ats_target_job' => $this->atsTargetJob])->saveQuietly();
            $this->savedAt = now()->format('H:i:s');

            return;
        }

        $uiOnly = [
            'activeTab', 'proSubTab', 'previewMode', 'openSectionId', 'photoUpload',
            'showCaseStudyPicker', 'selectedCaseStudyIds', 'photoVersion',
            'snapshotLabel', 'selectedMasterResumeId', 'proFlash', 'sharePasswordInput', 'activeLetterId',
            'newLinkLabel', 'newLinkRecipientName', 'newLinkRecipientCompany', 'newLinkExpiryPreset',
            'newLinkCustomExpiry', 'newLinkPassword', 'newLinkWelcomeNote', 'newLinkAllowDownload',
            'newLinkIncludeCoverLetter', 'newLinkShowPortfolioBridge', 'newLinkNotifyOnOpen', 'expandedShareLinkId',
        ];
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
        if (in_array($tab, ['identity', 'content', 'templates', 'layout', 'pro'], true)) {
            $this->activeTab = $tab;
            $this->proFlash = null;
            if ($tab === 'pro' && $this->proSubTab === 'letter' && $this->activeLetterId !== null) {
                $this->previewMode = 'letter';
            } elseif ($tab !== 'pro') {
                $this->previewMode = 'cv';
            }
        }
    }

    public function setProSubTab(string $subTab): void
    {
        if (in_array($subTab, ['ats', 'letter', 'versions', 'share'], true)) {
            $this->proSubTab = $subTab;
            $this->proFlash = null;
            $this->previewMode = ($subTab === 'letter' && $this->activeLetterId !== null) ? 'letter' : 'cv';
        }
    }

    public function setPreviewMode(string $mode): void
    {
        $this->previewMode = $mode === 'letter' && $this->activeLetterId !== null ? 'letter' : 'cv';
    }

    // =========================================================================
    // Phase 2: Cover Letter
    // =========================================================================
    public function createCoverLetter(): void
    {
        Gate::authorize('update', $this->resume);

        $letter = ResumeCoverLetter::create(array_merge(
            ResumeCoverLetter::defaultForResume($this->resume),
            [
                'resume_id' => $this->resume->id,
                'user_id' => auth()->id(),
            ]
        ));

        $this->loadLetterIntoState($letter);
        $this->activeTab = 'pro';
        $this->proSubTab = 'letter';
        $this->previewMode = 'letter';
        $this->proFlash = 'Lettre de motivation créée.';
    }

    public function selectCoverLetter(int $letterId): void
    {
        Gate::authorize('update', $this->resume);
        $letter = $this->resume->coverLetters()->whereKey($letterId)->first();
        if (! $letter) {
            return;
        }
        $this->loadLetterIntoState($letter);
        $this->previewMode = 'letter';
    }

    public function saveCoverLetter(): void
    {
        Gate::authorize('update', $this->resume);
        if (! $this->activeLetterId) {
            return;
        }

        $letter = $this->resume->coverLetters()->whereKey($this->activeLetterId)->first();
        if (! $letter) {
            return;
        }

        $letter->update([
            'title' => Str::limit(trim((string) ($this->letterData['title'] ?? 'Lettre de motivation')) ?: 'Lettre de motivation', 180, ''),
            'recipient_name' => (string) ($this->letterData['recipient_name'] ?? ''),
            'recipient_role' => (string) ($this->letterData['recipient_role'] ?? ''),
            'recipient_company' => (string) ($this->letterData['recipient_company'] ?? ''),
            'recipient_address' => (string) ($this->letterData['recipient_address'] ?? ''),
            'location_date' => (string) ($this->letterData['location_date'] ?? ''),
            'subject' => (string) ($this->letterData['subject'] ?? ''),
            'salutation' => (string) ($this->letterData['salutation'] ?? ''),
            'body' => (string) ($this->letterData['body'] ?? ''),
            'closing' => (string) ($this->letterData['closing'] ?? ''),
            'signature_name' => (string) ($this->letterData['signature_name'] ?? ''),
        ]);

        $this->savedAt = now()->format('H:i:s');
    }

    public function deleteCoverLetter(int $letterId): void
    {
        Gate::authorize('update', $this->resume);
        $letter = $this->resume->coverLetters()->whereKey($letterId)->first();
        if (! $letter) {
            return;
        }

        $letter->delete();
        $next = $this->resume->coverLetters()->first();
        if ($next) {
            $this->loadLetterIntoState($next);
        } else {
            $this->activeLetterId = null;
            $this->letterData = [];
            $this->previewMode = 'cv';
        }
        $this->proFlash = 'Lettre supprimée.';
    }

    private function loadLetterIntoState(ResumeCoverLetter $letter): void
    {
        $this->activeLetterId = $letter->id;
        $this->letterData = [
            'title' => (string) $letter->title,
            'recipient_name' => (string) ($letter->recipient_name ?? ''),
            'recipient_role' => (string) ($letter->recipient_role ?? ''),
            'recipient_company' => (string) ($letter->recipient_company ?? ''),
            'recipient_address' => (string) ($letter->recipient_address ?? ''),
            'location_date' => (string) ($letter->location_date ?? ''),
            'subject' => (string) ($letter->subject ?? ''),
            'salutation' => (string) ($letter->salutation ?? ''),
            'body' => (string) ($letter->body ?? ''),
            'closing' => (string) ($letter->closing ?? ''),
            'signature_name' => (string) ($letter->signature_name ?? ''),
        ];
    }

    // =========================================================================
    // Phase 2: Snapshots & Master CV Library
    // =========================================================================
    public function createSnapshot(): void
    {
        Gate::authorize('update', $this->resume);
        $this->persist();
        $label = trim($this->snapshotLabel) !== '' ? trim($this->snapshotLabel) : 'Version du '.now()->format('d/m/Y H:i');
        $this->resume->createSnapshot($label);
        $this->snapshotLabel = '';
        $this->proFlash = 'Version sauvegardée : '.$label;
    }

    public function restoreSnapshot(int $snapshotId): void
    {
        Gate::authorize('update', $this->resume);
        $snapshot = $this->resume->snapshots()->whereKey($snapshotId)->first();
        if (! $snapshot) {
            return;
        }

        $this->resume->restoreSnapshot($snapshot, backupCurrent: true);
        $this->resume->refresh();

        $schema = app(CvSchemaService::class);
        $this->locale = $this->resume->locale;
        $this->template = $this->resume->template;
        $this->basics = $schema->normalizeBasics((array) $this->resume->basics);
        $this->sections = $schema->normalizeSections((array) $this->resume->sections, $this->locale);
        $this->design = $schema->normalizeDesign((array) $this->resume->design, $this->template);
        $this->openSectionId = $this->sections[0]['id'] ?? null;
        $this->savedAt = now()->format('H:i:s');
        $this->proFlash = 'Version restaurée (copie de sécurité créée automatiquement).';
    }

    public function deleteSnapshot(int $snapshotId): void
    {
        Gate::authorize('update', $this->resume);
        $this->resume->snapshots()->whereKey($snapshotId)->delete();
        $this->proFlash = 'Version supprimée.';
    }

    public function importSectionFromMaster(int $masterId, string $sectionId): void
    {
        Gate::authorize('update', $this->resume);
        $master = $this->authorizedMasterResume($masterId);
        if (! $master) {
            return;
        }

        foreach ($master->resolvedSections() as $sec) {
            if ($sec['id'] === $sectionId) {
                $clone = $sec;
                $clone['id'] = Str::uuid()->toString();
                $clone['items'] = array_map(function (array $it): array {
                    $it['id'] = Str::uuid()->toString();

                    return $it;
                }, $sec['items'] ?? []);
                $this->sections[] = $clone;
                $this->openSectionId = $clone['id'];
                $this->persist();
                $this->proFlash = 'Section « '.$clone['title'].' » importée depuis le CV Maître.';

                return;
            }
        }
    }

    public function importItemFromMaster(int $masterId, string $sectionType, string $itemId): void
    {
        Gate::authorize('update', $this->resume);
        $master = $this->authorizedMasterResume($masterId);
        if (! $master) {
            return;
        }

        $foundItem = null;
        $sourceTitle = null;
        foreach ($master->resolvedSections() as $sec) {
            if ($sec['type'] !== $sectionType) {
                continue;
            }
            foreach ($sec['items'] ?? [] as $it) {
                if ($it['id'] === $itemId) {
                    $foundItem = $it;
                    $sourceTitle = $sec['title'];
                    break 2;
                }
            }
        }

        if (! $foundItem) {
            return;
        }

        $foundItem['id'] = Str::uuid()->toString();
        $foundItem['enabled'] = true;

        $targetIdx = null;
        foreach ($this->sections as $i => $s) {
            if ($s['type'] === $sectionType) {
                $targetIdx = $i;
                break;
            }
        }

        if ($targetIdx === null) {
            $schema = app(CvSchemaService::class);
            $this->sections[] = [
                'id' => Str::uuid()->toString(),
                'type' => $sectionType,
                'title' => $sourceTitle ?: $schema->defaultSectionTitle($sectionType, $this->locale),
                'enabled' => true,
                'page_break_before' => false,
                'column' => $schema->sectionTypes()[$sectionType]['default_column'] ?? 'main',
                'content' => '',
                'items' => [],
            ];
            $targetIdx = count($this->sections) - 1;
        }

        $this->sections[$targetIdx]['items'][] = $foundItem;
        $this->openSectionId = $this->sections[$targetIdx]['id'];
        $this->persist();
        $this->proFlash = 'Élément ajouté depuis votre CV Maître.';
    }

    private function authorizedMasterResume(int $masterId): ?Resume
    {
        $master = Resume::find($masterId);
        if (! $master) {
            return null;
        }

        if (! auth()->user()?->is_admin && (int) $master->user_id !== (int) auth()->id()) {
            abort(403, 'Accès refusé à ce CV Maître.');
        }

        return $master;
    }

    // =========================================================================
    // Phase 2: Private Share Link
    // =========================================================================
    public function saveShareSettings(): void
    {
        Gate::authorize('update', $this->resume);

        $token = $this->resume->share_token;
        if ($this->shareEnabled && blank($token)) {
            $token = Str::random(32);
        }

        $expiresAt = filled($this->shareExpiresAt) ? \Illuminate\Support\Carbon::parse($this->shareExpiresAt) : null;

        $this->resume->forceFill([
            'share_enabled' => $this->shareEnabled,
            'share_allow_download' => $this->shareAllowDownload,
            'share_token' => $token,
            'share_expires_at' => $expiresAt,
        ])->save();

        $this->resume->refresh();
        $this->savedAt = now()->format('H:i:s');
    }

    public function regenerateShareToken(): void
    {
        Gate::authorize('update', $this->resume);
        $this->resume->forceFill([
            'share_token' => Str::random(32),
            'share_enabled' => true,
        ])->save();
        $this->resume->refresh();
        $this->shareEnabled = true;
        $this->proFlash = 'Nouveau lien secret généré (l’ancien ne fonctionne plus).';
    }

    public function setSharePassword(): void
    {
        Gate::authorize('update', $this->resume);
        $pwd = trim($this->sharePasswordInput);
        if (mb_strlen($pwd) < 4) {
            $this->addError('sharePasswordInput', 'Le mot de passe doit contenir au moins 4 caractères.');

            return;
        }

        $this->resume->forceFill([
            'share_password_hash' => Hash::make($pwd),
        ])->save();
        $this->resume->refresh();
        $this->sharePasswordInput = '';
        $this->proFlash = 'Mot de passe de protection activé.';
    }

    public function clearSharePassword(): void
    {
        Gate::authorize('update', $this->resume);
        $this->resume->forceFill(['share_password_hash' => null])->save();
        $this->resume->refresh();
        $this->proFlash = 'Mot de passe retiré.';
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
                'divider_style', 'section_gap', 'item_gap', 'bullet_gap', 'header_gap', 'summary_line_height', 'show_photo', 'show_icons',
                'margin_top_mm', 'margin_bottom_mm', 'social_links_placement', 'tags_style',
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
            $this->design['line_height'] = 1.38;
            $this->design['summary_line_height'] = 1.48;
            $this->design['header_gap'] = 6;
            $this->design['margin_mm'] = 10;
            $this->design['margin_top_mm'] = 12;
            $this->design['margin_bottom_mm'] = 11;
            $this->design['section_gap'] = 14;
            $this->design['item_gap'] = 9;
            $this->design['bullet_gap'] = 2;
        } elseif ($density === 'airy') {
            $this->design['font_size_scale'] = 100;
            $this->design['line_height'] = 1.58;
            $this->design['summary_line_height'] = 1.74;
            $this->design['header_gap'] = 12;
            $this->design['margin_mm'] = 16;
            $this->design['margin_top_mm'] = 20;
            $this->design['margin_bottom_mm'] = 18;
            $this->design['section_gap'] = 26;
            $this->design['item_gap'] = 17;
            $this->design['bullet_gap'] = 6;
        } else {
            $this->design['font_size_scale'] = 97;
            $this->design['line_height'] = 1.48;
            $this->design['summary_line_height'] = 1.62;
            $this->design['header_gap'] = 9;
            $this->design['margin_mm'] = 13;
            $this->design['margin_top_mm'] = 16;
            $this->design['margin_bottom_mm'] = 14;
            $this->design['section_gap'] = 20;
            $this->design['item_gap'] = 13;
            $this->design['bullet_gap'] = 4;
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

    public function openShareTab(): void
    {
        $this->activeTab = 'pro';
        $this->proSubTab = 'share';
        $this->proFlash = null;
    }

    public function createShareLink(): void
    {
        Gate::authorize('update', $this->resume);

        $this->validate([
            'newLinkLabel' => ['nullable', 'string', 'max:160'],
            'newLinkRecipientName' => ['nullable', 'string', 'max:120'],
            'newLinkRecipientCompany' => ['nullable', 'string', 'max:160'],
            'newLinkWelcomeNote' => ['nullable', 'string', 'max:1000'],
            'newLinkExpiryPreset' => ['required', 'in:7,14,30,custom,never'],
            'newLinkCustomExpiry' => [
                $this->newLinkExpiryPreset === 'custom' ? 'required' : 'nullable',
                'date_format:Y-m-d\\TH:i',
                'after:now',
            ],
        ]);

        $autoLabel = implode(' — ', array_filter([
            trim($this->newLinkRecipientCompany),
            trim($this->newLinkRecipientName),
        ]));
        $label = trim($this->newLinkLabel) ?: ($autoLabel !== '' ? $autoLabel : 'Partage CV — '.now()->format('d/m/Y H:i'));
        $welcomeNote = trim($this->newLinkWelcomeNote) ?: ResumeShareLink::defaultWelcomeMessage($this->locale);

        $expiresAt = match ($this->newLinkExpiryPreset) {
            '7' => now()->addDays(7),
            '14' => now()->addDays(14),
            '30' => now()->addDays(30),
            'custom' => filled($this->newLinkCustomExpiry) ? \Illuminate\Support\Carbon::parse($this->newLinkCustomExpiry) : null,
            default => null,
        };

        $link = $this->resume->shareLinks()->create([
            'user_id' => $this->resume->user_id,
            'label' => $label,
            'recipient_name' => trim($this->newLinkRecipientName) ?: null,
            'recipient_company' => trim($this->newLinkRecipientCompany) ?: null,
            'welcome_note' => $welcomeNote,
            'allow_download' => $this->newLinkAllowDownload,
            'include_cover_letter' => $this->newLinkIncludeCoverLetter,
            'show_portfolio_bridge' => $this->newLinkShowPortfolioBridge,
            'notify_on_open' => $this->newLinkNotifyOnOpen,
            'password_hash' => null,
            'is_active' => true,
            'expires_at' => $expiresAt,
        ]);

        $this->reset([
            'newLinkLabel',
            'newLinkRecipientName',
            'newLinkRecipientCompany',
            'newLinkCustomExpiry',
            'newLinkPassword',
        ]);
        $this->newLinkWelcomeNote = ResumeShareLink::defaultWelcomeMessage($this->locale);
        $this->newLinkExpiryPreset = '14';
        $this->newLinkAllowDownload = true;
        $this->newLinkIncludeCoverLetter = false;
        $this->newLinkShowPortfolioBridge = true;
        $this->newLinkNotifyOnOpen = false;
        $this->expandedShareLinkId = $link->id;
        $this->proFlash = 'Lien de partage prêt à être copié.';
        $this->savedAt = now()->format('H:i:s');
    }

    public function toggleShareLinkActive(int $linkId): void
    {
        Gate::authorize('update', $this->resume);
        $link = ResumeShareLink::where('resume_id', $this->resume->id)->find($linkId);
        if (! $link) {
            return;
        }

        $link->forceFill(['is_active' => ! $link->is_active])->save();
        $this->proFlash = $link->is_active ? 'Lien réactivé.' : 'Lien révoqué.';
    }

    public function deleteShareLink(int $linkId): void
    {
        Gate::authorize('update', $this->resume);
        $link = ResumeShareLink::where('resume_id', $this->resume->id)->find($linkId);
        if (! $link) {
            return;
        }

        $link->delete();
        if ($this->expandedShareLinkId === $linkId) {
            $this->expandedShareLinkId = null;
        }
        $this->proFlash = 'Lien recruteur supprimé.';
    }

    public function toggleShareLinkTimeline(int $linkId): void
    {
        $this->expandedShareLinkId = $this->expandedShareLinkId === $linkId ? null : $linkId;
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

    public function render(CvSchemaService $schema, CvAtsAnalyzerService $atsAnalyzer)
    {
        $hasPhoto = $this->resume->hasValidPhotoPath() && Storage::disk('local')->exists($this->resume->photo_path);
        $photoUrl = $hasPhoto ? route('cv.photo', ['resume' => $this->resume, 'v' => $this->photoVersion]) : null;
        $caseStudies = auth()->user()?->is_admin ? CaseStudy::orderBy('sort_order')->orderByDesc('published_at')->get(['id', 'client_name', 'title', 'category', 'timeline']) : collect();
        $activeTemplateMeta = $schema->templateMeta($this->template);
        $normalizedDesign = $schema->normalizeDesign($this->design, $this->template);
        $fontPairing = $schema->fontPairings()[$normalizedDesign['font_pairing']] ?? $schema->fontPairings()['jakarta-jakarta'];

        // Phase 2 view data
        $atsAnalysis = $atsAnalyzer->analyze($this->resume, $this->atsTargetJob);
        $coverLetters = $this->resume->coverLetters()->get();
        $activeLetter = $this->activeLetterId ? $coverLetters->firstWhere('id', $this->activeLetterId) : null;
        $snapshots = $this->resume->snapshots()->get();
        $masterResumes = Resume::where('user_id', $this->resume->user_id)
            ->where('is_master', true)
            ->whereKeyNot($this->resume->id)
            ->latest('updated_at')
            ->get();
        $selectedMaster = $this->selectedMasterResumeId
            ? $masterResumes->firstWhere('id', $this->selectedMasterResumeId)
            : $masterResumes->first();
        $shareLinks = $this->resume->shareLinks()
            ->with(['events' => fn ($q) => $q->limit(25)])
            ->get();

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
            'atsAnalysis' => $atsAnalysis,
            'coverLetters' => $coverLetters,
            'activeLetter' => $activeLetter,
            'snapshots' => $snapshots,
            'masterResumes' => $masterResumes,
            'selectedMaster' => $selectedMaster,
            'shareLinks' => $shareLinks,
        ]);
    }
}
