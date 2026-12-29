<?php

namespace App\Filament\Resources\Resumes\Pages;

use App\Filament\Resources\Resumes\ResumeResource;
use App\Models\User;
use App\Services\Cv\CvSchemaService;
use Filament\Resources\Pages\CreateRecord;

class CreateResume extends CreateRecord
{
    protected static string $resource = ResumeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $schema = app(CvSchemaService::class);
        $locale = $data['locale'] ?? 'fr';
        $template = $data['template'] ?? 'executive';
        $owner = User::find($data['user_id'] ?? null) ?? auth()->user();

        $data['basics'] = $schema->defaultBasics($owner);
        $data['sections'] = $schema->defaultSections($locale);
        $data['design'] = $schema->defaultDesign($template);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return route('cv.studio', $this->record);
    }
}
