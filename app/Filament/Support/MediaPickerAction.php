<?php

namespace App\Filament\Support;

use App\Filament\Pages\MediaLibrary;
use App\Services\MediaLibraryService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class MediaPickerAction
{
    public static function forFileUpload(
        string $fieldName,
        ?string $actionName = null,
        ?string $autoAltField = null,
        string $label = 'Choisir dans la médiathèque',
    ): Action {
        return self::buildAction(
            actionName: $actionName ?? 'pickMedia_'.Str::slug($fieldName, '_'),
            label: $label,
            includeSvg: false,
            onSelect: function (array $item, Set $set, Get $get) use ($fieldName, $autoAltField): void {
                $storagePath = app(MediaLibraryService::class)->ensureOnPublicDisk((string) $item['id']);
                if ($storagePath === null) {
                    Notification::make()
                        ->title('Image introuvable')
                        ->body('Impossible de charger le fichier sélectionné sur le disque public.')
                        ->danger()
                        ->send();

                    return;
                }

                $set($fieldName, [(string) Str::uuid() => $storagePath]);

                if ($autoAltField !== null && blank($get($autoAltField))) {
                    $set($autoAltField, Str::headline(pathinfo((string) $item['name'], PATHINFO_FILENAME)));
                }

                Notification::make()
                    ->title('Image sélectionnée')
                    ->body((string) $item['name'])
                    ->success()
                    ->send();
            },
        );
    }

    public static function forPathInput(
        string $fieldName,
        bool $includeSvg = true,
        ?string $actionName = null,
        ?string $autoAltField = null,
        ?string $clearField = null,
        string $label = 'Choisir dans la médiathèque',
    ): Action {
        return self::buildAction(
            actionName: $actionName ?? 'pickMedia_'.Str::slug($fieldName, '_'),
            label: $label,
            includeSvg: $includeSvg,
            onSelect: function (array $item, Set $set, Get $get) use ($fieldName, $autoAltField, $clearField): void {
                $set($fieldName, (string) $item['relative_url']);

                if ($clearField !== null) {
                    $set($clearField, null);
                }

                if ($autoAltField !== null && blank($get($autoAltField))) {
                    $set($autoAltField, Str::headline(pathinfo((string) $item['name'], PATHINFO_FILENAME)));
                }

                Notification::make()
                    ->title('Image sélectionnée')
                    ->body((string) $item['name'])
                    ->success()
                    ->send();
            },
        );
    }

    public static function forMarkdownInsert(
        string $fieldName,
        ?string $actionName = null,
        string $label = 'Insérer une image de la médiathèque',
    ): Action {
        return self::buildAction(
            actionName: $actionName ?? 'insertMedia_'.Str::slug($fieldName, '_'),
            label: $label,
            includeSvg: true,
            onSelect: function (array $item, Set $set, Get $get) use ($fieldName): void {
                $current = (string) ($get($fieldName) ?? '');
                $separator = trim($current) === '' ? '' : "\n\n";
                $set($fieldName, rtrim($current).$separator.$item['markdown']."\n");

                Notification::make()
                    ->title('Image insérée dans le contenu')
                    ->body((string) $item['name'])
                    ->success()
                    ->send();
            },
        );
    }

    private static function buildAction(
        string $actionName,
        string $label,
        bool $includeSvg,
        callable $onSelect,
    ): Action {
        return Action::make($actionName)
            ->label($label)
            ->icon(Heroicon::OutlinedPhoto)
            ->color('primary')
            ->modalHeading('Sélectionner une image dans la médiathèque')
            ->modalWidth(Width::FiveExtraLarge)
            ->modalSubmitActionLabel('Utiliser cette image')
            ->modalCancelActionLabel('Annuler')
            ->schema([
                ViewField::make('selected_media_id')
                    ->hiddenLabel()
                    ->view('filament.forms.components.media-library-picker')
                    ->viewData(fn (): array => [
                        ...app(MediaLibraryService::class)->listPickerItems(includeSvg: $includeSvg),
                        'includeSvg' => $includeSvg,
                        'mediaLibraryUrl' => MediaLibrary::getUrl(),
                    ]),

                FileUpload::make('uploaded_image')
                    ->label('Ou importer une nouvelle image dans la médiathèque')
                    ->image()
                    ->disk('public')
                    ->directory(fn (): string => 'media/'.now()->format('Y/m'))
                    ->visibility('public')
                    ->maxSize(10240)
                    ->helperText('Optionnel : si vous téléversez une image ici, elle est ajoutée à la médiathèque et sélectionnée immédiatement.'),
            ])
            ->action(function (array $data, Set $set, Get $get) use ($onSelect): void {
                $item = self::resolveSelectedItem($data);

                if ($item === null) {
                    Notification::make()
                        ->title('Aucune image sélectionnée')
                        ->body('Cliquez sur une vignette de la médiathèque ou téléversez une nouvelle image.')
                        ->warning()
                        ->send();

                    return;
                }

                $onSelect($item, $set, $get);
            });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function resolveSelectedItem(array $data): ?array
    {
        $service = app(MediaLibraryService::class);

        $uploaded = $data['uploaded_image'] ?? null;
        if (is_array($uploaded)) {
            $uploaded = Arr::first($uploaded);
        }

        if (is_string($uploaded) && trim($uploaded) !== '') {
            $encoded = MediaLibraryService::encodeId('storage', ltrim(str_replace('\\', '/', $uploaded), '/'));
            $found = $service->findById($encoded);
            if ($found !== null) {
                return $found;
            }
        }

        $selectedId = $data['selected_media_id'] ?? null;
        if (is_string($selectedId) && trim($selectedId) !== '') {
            return $service->findById(trim($selectedId));
        }

        return null;
    }
}
