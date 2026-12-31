<?php

namespace App\Filament\Pages;

use App\Services\MediaLibraryService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Livewire\WithFileUploads;
use UnitEnum;

class MediaLibrary extends Page
{
    use WithFileUploads;

    protected string $view = 'filament.pages.media-library';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Contenu';

    protected static ?string $navigationLabel = 'Médiathèque';

    protected static ?string $title = 'Médiathèque';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'media-library';

    public string $type = 'all';

    public string $source = 'all';

    public string $folder = 'all';

    public string $search = '';

    public string $sort = 'newest';

    public string $viewMode = 'grid';

    public bool $showUploader = false;

    public string $uploadDirectory = '';

    /** @var array<int, mixed> */
    public array $uploads = [];

    public ?string $selectedId = null;

    public function mount(): void
    {
        $this->uploadDirectory = 'media/'.now()->format('Y/m');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('toggleUploader')
                ->label('Ajouter des médias')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('primary')
                ->action(function (): void {
                    $this->showUploader = ! $this->showUploader;
                }),

            Action::make('refresh')
                ->label('Actualiser')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (): void {
                    Notification::make()
                        ->title('Médiathèque actualisée')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function saveUploads(MediaLibraryService $service): void
    {
        $this->validate([
            'uploads' => ['required', 'array', 'min:1'],
            'uploads.*' => ['file', 'max:51200'],
            'uploadDirectory' => ['nullable', 'string', 'max:120'],
        ], [
            'uploads.required' => 'Sélectionnez au moins un fichier à importer.',
            'uploads.*.max' => 'Chaque fichier doit peser moins de 50 Mo.',
        ]);

        $imported = 0;
        $errors = [];

        foreach ($this->uploads as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            try {
                $service->upload($file, $this->uploadDirectory ?: ('media/'.now()->format('Y/m')));
                $imported++;
            } catch (InvalidArgumentException $e) {
                $errors[] = $file->getClientOriginalName().' : '.$e->getMessage();
            }
        }

        $this->uploads = [];

        if ($imported > 0) {
            $this->showUploader = false;
            Notification::make()
                ->title($imported.' fichier(s) importé(s) dans la médiathèque')
                ->success()
                ->send();
        }

        if ($errors !== []) {
            Notification::make()
                ->title('Certains fichiers n’ont pas été importés')
                ->body(implode(' · ', $errors))
                ->danger()
                ->send();
        }
    }

    public function selectItem(string $id): void
    {
        $this->selectedId = $id;
    }

    public function closeInspector(): void
    {
        $this->selectedId = null;
    }

    public function deleteSelected(MediaLibraryService $service): void
    {
        if ($this->selectedId === null) {
            return;
        }

        $this->deleteItem($this->selectedId, $service);
    }

    public function deleteItem(string $id, MediaLibraryService $service): void
    {
        if ($service->deleteById($id)) {
            if ($this->selectedId === $id) {
                $this->selectedId = null;
            }
            Notification::make()
                ->title('Fichier supprimé définitivement')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Suppression impossible')
                ->body('Les assets statiques du thème (public/images, public/videos) sont protégés en lecture seule.')
                ->warning()
                ->send();
        }
    }

    public function resetFilters(): void
    {
        $this->type = 'all';
        $this->source = 'all';
        $this->folder = 'all';
        $this->search = '';
        $this->sort = 'newest';
    }

    /**
     * @return array<string, mixed>
     */
    public function getLibraryProperty(): array
    {
        return app(MediaLibraryService::class)->listAll(
            type: $this->type,
            source: $this->source,
            folder: $this->folder,
            search: $this->search,
            sort: $this->sort,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getSelectedItemProperty(): ?array
    {
        if ($this->selectedId === null) {
            return null;
        }

        return app(MediaLibraryService::class)->findById($this->selectedId);
    }

    /**
     * @return array<string, string>
     */
    public function uploadDirectoryOptions(): array
    {
        $currentMonth = 'media/'.now()->format('Y/m');

        return [
            $currentMonth => 'Médiathèque ('.$currentMonth.')',
            'proposals/proofs' => 'Preuves Propositions (proposals/proofs)',
            'proposals/intro-media' => 'Capsules Intro Propositions (proposals/intro-media)',
            'blog/attachments' => 'Articles Blog (blog/attachments)',
        ];
    }
}
