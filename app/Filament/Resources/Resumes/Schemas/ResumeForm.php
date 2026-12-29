<?php

namespace App\Filament\Resources\Resumes\Schemas;

use App\Services\Cv\CvSchemaService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ResumeForm
{
    public static function configure(Schema $schema): Schema
    {
        $cvSchema = app(CvSchemaService::class);
        $templateOptions = collect($cvSchema->templates())
            ->mapWithKeys(fn (array $t, string $key): array => [$key => $t['name']])
            ->all();

        return $schema
            ->components([
                Section::make('Paramètres du CV')
                    ->columns(2)
                    ->description('Le contenu détaillé, la photo, les couleurs et la mise en page s’éditent en temps réel dans le Studio split-screen.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Titre interne (ex. CMO FR, Stratège IA EN)')
                            ->required()
                            ->maxLength(180),

                        Select::make('user_id')
                            ->label('Propriétaire')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->default(fn () => auth()->id())
                            ->required(),

                        Select::make('template')
                            ->label('Template de départ')
                            ->options($templateOptions)
                            ->default('timeline-ribbon')
                            ->required(),

                        Select::make('locale')
                            ->label('Langue du CV')
                            ->options($cvSchema->locales())
                            ->default('fr')
                            ->required(),

                        Toggle::make('is_master')
                            ->label('Définir comme CV Maître')
                            ->helperText('Votre base complète de référence à dupliquer selon chaque opportunité.')
                            ->default(false),
                    ]),
            ]);
    }
}
