<?php

namespace App\Filament\Resources\Courses\Schemas;

use App\Services\SeoService;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Studio Formation')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Informations & Tarifs')
                            ->icon(Heroicon::OutlinedAcademicCap)
                            ->schema([
                                Section::make('Informations générales')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->label('Titre de la formation')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(fn (Set $set, Get $get, ?string $state) => blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null),

                                        TextInput::make('slug')
                                            ->label('Slug URL')
                                            ->prefix('/formations/')
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(255),

                                        TextInput::make('subtitle')
                                            ->label('Sous-titre')
                                            ->maxLength(255)
                                            ->live(onBlur: true)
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
                            ]),

                        Tab::make('Médias & Supports')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->schema([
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
                            ]),

                        Tab::make('SEO & Aperçu SERP')
                            ->icon(Heroicon::OutlinedMagnifyingGlass)
                            ->schema([
                                Section::make('Aperçu Google (SERP) & Analyse SEO en direct')
                                    ->columns(2)
                                    ->schema([
                                        Placeholder::make('course_serp_preview')
                                            ->label('Aperçu résultat Google')
                                            ->content(function (Get $get): HtmlString {
                                                $baseTitle = $get('title') ?: 'Formation';
                                                $title = e($get('meta_title') ?: ($baseTitle.' — Formation | Zayn LONDJI'));
                                                $slug = e($get('slug') ?: 'formation');
                                                $desc = e($get('meta_description') ?: ($get('subtitle') ?: 'Rédigez une meta description claire (125–160 caractères).'));
                                                $base = e(app(SeoService::class)->baseUrl());

                                                return new HtmlString(
                                                    '<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 space-y-1.5">'
                                                    .'<div class="text-xs text-gray-500">'.$base.' › formations › '.$slug.'</div>'
                                                    .'<div class="text-base font-semibold text-blue-700 dark:text-blue-400 leading-snug">'.Str::limit($title, 65).'</div>'
                                                    .'<div class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">'.Str::limit($desc, 165).'</div>'
                                                    .'</div>'
                                                );
                                            }),

                                        Placeholder::make('course_seo_checklist')
                                            ->label('Checklist SEO temps réel')
                                            ->content(function (Get $get): HtmlString {
                                                $kw = mb_strtolower(trim((string) ($get('focus_keyword') ?? '')));
                                                $title = (string) ($get('meta_title') ?: (($get('title') ?: 'Formation').' — Formation | Zayn LONDJI'));
                                                $desc = (string) ($get('meta_description') ?: ($get('subtitle') ?? ''));
                                                $hasCover = filled($get('og_image')) || filled($get('cover_image'));

                                                $checks = [
                                                    ['ok' => mb_strlen($title) >= 35 && mb_strlen($title) <= 65, 'label' => 'Meta Title optimal ('.mb_strlen($title).' car. · cible 45–60)'],
                                                    ['ok' => mb_strlen($desc) >= 110 && mb_strlen($desc) <= 165, 'label' => 'Meta Description optimale ('.mb_strlen($desc).' car. · cible 125–160)'],
                                                    ['ok' => $kw !== '' && str_contains(mb_strtolower($title), $kw), 'label' => $kw === '' ? 'Définir un mot-clé principal (Focus Keyword)' : 'Mot-clé présent dans le Meta Title'],
                                                    ['ok' => $hasCover, 'label' => 'Image de couverture / Open Graph renseignée'],
                                                ];

                                                $score = collect($checks)->where('ok', true)->count();
                                                $total = count($checks);
                                                $pct = (int) round(($score / $total) * 100);
                                                $badgeColor = $pct >= 75 ? 'bg-emerald-100 text-emerald-800' : ($pct >= 50 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800');
                                                $rows = collect($checks)->map(fn (array $c): string => '<li class="flex items-center gap-2 text-xs">'.($c['ok'] ? '<span class="text-emerald-600 font-bold">✓</span>' : '<span class="text-amber-500 font-bold">•</span>').'<span>'.e($c['label']).'</span></li>')->implode('');

                                                return new HtmlString(
                                                    '<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 space-y-2.5">'
                                                    .'<div class="flex items-center justify-between"><span class="text-xs font-semibold">Score SEO</span><span class="px-2.5 py-0.5 rounded-full text-xs font-bold '.$badgeColor.'">'.$pct.'% ('.$score.'/'.$total.')</span></div>'
                                                    .'<ul class="space-y-1">'.$rows.'</ul>'
                                                    .'</div>'
                                                );
                                            }),
                                    ]),

                                Section::make('Balises Méta & Indexation')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('focus_keyword')
                                            ->label('Mot-clé principal (Focus Keyword)')
                                            ->maxLength(160)
                                            ->live(onBlur: true),

                                        TextInput::make('canonical_url')
                                            ->label('URL Canonique (optionnel)')
                                            ->url()
                                            ->placeholder('Laissez vide pour l’URL par défaut'),

                                        TextInput::make('meta_title')
                                            ->label('Meta Title (45–60 caractères conseillés)')
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' caractères')
                                            ->columnSpanFull(),

                                        Textarea::make('meta_description')
                                            ->label('Meta Description (125–160 caractères conseillés)')
                                            ->maxLength(320)
                                            ->rows(3)
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' caractères')
                                            ->columnSpanFull(),

                                        FileUpload::make('og_image')
                                            ->label('Image de partage social (OpenGraph 1200×630)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('courses/og')
                                            ->visibility('public')
                                            ->maxSize(10240),

                                        Toggle::make('robots_noindex')
                                            ->label('Empêcher l’indexation Google (noindex)')
                                            ->default(false)
                                            ->inline(false),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
