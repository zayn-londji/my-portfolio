<?php

namespace App\Filament\Resources\Courses\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informations générales')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Titre de la formation')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),

                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('subtitle')
                            ->label('Sous-titre')
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Description')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),

                        Select::make('level')
                            ->label('Niveau')
                            ->options([
                                'Débutant' => 'Débutant',
                                'Intermédiaire' => 'Intermédiaire',
                                'Avancé' => 'Avancé',
                                'Tous niveaux' => 'Tous niveaux',
                                'Créatif & Stratégique' => 'Créatif & Stratégique',
                            ])
                            ->default('Intermédiaire')
                            ->required(),

                        TextInput::make('duration_label')
                            ->label('Durée affichée')
                            ->placeholder('ex. 6h30 · 28 vidéos')
                            ->maxLength(100),
                    ]),

                Section::make('Tarification double devise (EUR / XAF)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('price_cents')
                            ->label('Prix en Euros (EUR)')
                            ->numeric()
                            ->suffix('€')
                            ->default(0)
                            ->formatStateUsing(fn (?int $state): float => $state ? $state / 100 : 0)
                            ->dehydrateStateUsing(fn ($state): int => (int) round(((float) $state) * 100))
                            ->helperText('Saisissez le montant en euros (ex. 149). Stocké automatiquement en centimes.'),

                        TextInput::make('price_xaf')
                            ->label('Prix en Francs CFA (XAF)')
                            ->numeric()
                            ->suffix('FCFA')
                            ->default(0)
                            ->helperText('Montant entier en FCFA (ex. 95000).'),
                    ]),

                Section::make('Médias, points forts & publication')
                    ->columns(2)
                    ->schema([
                        TextInput::make('cover_image')
                            ->label('Image de couverture (URL ou chemin)')
                            ->maxLength(255),

                        TextInput::make('promo_video_url')
                            ->label('Vidéo de présentation (URL embed)')
                            ->url()
                            ->maxLength(255),

                        TagsInput::make('highlights')
                            ->label('Points forts (bénéfices clés)')
                            ->placeholder('Ajouter un point fort et appuyer sur Entrée')
                            ->columnSpanFull(),

                        Toggle::make('is_published')
                            ->label('Publiée sur le site')
                            ->default(true),

                        Toggle::make('is_featured')
                            ->label('Mise en avant sur l’accueil')
                            ->default(false),
                    ]),

                Section::make('Supports globaux du cours & Notes du formateur')
                    ->schema([
                        MarkdownEditor::make('course_notes_markdown')
                            ->label('Notes globales / Guide d’accompagnement du cours (Markdown)')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('course-notes')
                            ->fileAttachmentsMaxSize(10240)
                            ->columnSpanFull(),

                        Repeater::make('resources')
                            ->label('Supports téléchargeables du cours (PDF, Slides, Templates, Liens…)')
                            ->schema([
                                TextInput::make('label')
                                    ->label('Nom du support')
                                    ->placeholder('ex. Checklist complète PDF')
                                    ->required(),
                                Select::make('type')
                                    ->label('Type')
                                    ->options([
                                        'PDF' => 'Document PDF',
                                        'Slides' => 'Présentation / Slides',
                                        'Template' => 'Template / Modèle',
                                        'Lien' => 'Lien externe / Notion / Drive',
                                        'Autre' => 'Autre support',
                                    ])
                                    ->default('PDF'),
                                TextInput::make('url')
                                    ->label('Lien externe (optionnel)')
                                    ->url(),
                                FileUpload::make('file_path')
                                    ->label('Fichier à télécharger')
                                    ->disk('local')
                                    ->directory('course-resources')
                                    ->acceptedFileTypes([
                                        'application/pdf',
                                        'application/msword',
                                        'application/vnd.ms-excel',
                                        'application/vnd.ms-powerpoint',
                                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                        'application/zip',
                                        'application/x-zip-compressed',
                                    ])
                                    ->maxSize(20480)
                                    ->visibility('private'),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
