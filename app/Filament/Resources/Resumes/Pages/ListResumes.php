<?php

namespace App\Filament\Resources\Resumes\Pages;

use App\Filament\Resources\Resumes\ResumeResource;
use App\Models\Resume;
use App\Services\Cv\CvImportExportService;
use App\Services\Cv\CvSchemaService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ListResumes extends ListRecords
{
    protected static string $resource = ResumeResource::class;

    protected function getHeaderActions(): array
    {
        $cvSchema = app(CvSchemaService::class);
        $templateOptions = collect($cvSchema->templates())
            ->mapWithKeys(fn (array $t, string $key): array => [$key => $t['name']])
            ->all();

        return [
            Action::make('createInStudio')
                ->label('Nouveau CV dans le Studio')
                ->icon(Heroicon::OutlinedPlus)
                ->color('primary')
                ->form([
                    TextInput::make('title')
                        ->label('Titre du CV')
                        ->placeholder('Ex. CV CMO — Direction Marketing FR')
                        ->required()
                        ->maxLength(180),
                    Select::make('template')
                        ->label('Template de départ')
                        ->options($templateOptions)
                        ->default('timeline-ribbon')
                        ->required(),
                    Select::make('locale')
                        ->label('Langue')
                        ->options($cvSchema->locales())
                        ->default('fr')
                        ->required(),
                    Toggle::make('is_master')
                        ->label('CV Maître')
                        ->default(false),
                ])
                ->action(function (array $data) use ($cvSchema): void {
                    $user = auth()->user();
                    $locale = $data['locale'] ?? 'fr';
                    $template = $data['template'] ?? 'executive';

                    $resume = Resume::create([
                        'user_id' => $user->id,
                        'title' => $data['title'],
                        'locale' => $locale,
                        'template' => $template,
                        'is_master' => (bool) ($data['is_master'] ?? false),
                        'basics' => $cvSchema->defaultBasics($user),
                        'sections' => $cvSchema->defaultSections($locale),
                        'design' => $cvSchema->defaultDesign($template),
                    ]);

                    $this->redirect(route('cv.studio', $resume));
                }),

            Action::make('importJson')
                ->label('Importer JSON')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->form([
                    FileUpload::make('json_file')
                        ->label('Fichier JSON (zayn-cv/v1 ou JSON Resume)')
                        ->disk('local')
                        ->directory('cv-imports')
                        ->acceptedFileTypes(['application/json', 'text/plain'])
                        ->maxSize(2048)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $path = $data['json_file'] ?? null;
                    if (! is_string($path) || ! Storage::disk('local')->exists($path)) {
                        Notification::make()->title('Fichier introuvable')->danger()->send();

                        return;
                    }

                    try {
                        $raw = Storage::disk('local')->get($path);
                        $decoded = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
                        if (! is_array($decoded)) {
                            throw new \InvalidArgumentException('Contenu JSON invalide.');
                        }

                        $user = auth()->user();
                        $normalized = app(CvImportExportService::class)->fromJsonPayload($decoded, $user);

                        $resume = Resume::create([
                            'user_id' => $user->id,
                            ...$normalized,
                        ]);

                        Storage::disk('local')->delete($path);

                        $this->redirect(route('cv.studio', $resume));
                    } catch (Throwable $e) {
                        Storage::disk('local')->delete($path);
                        Notification::make()
                            ->title('Import échoué')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
