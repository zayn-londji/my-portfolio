<?php

namespace App\Filament\Resources\Courses\Schemas;

use App\Filament\Support\MediaPickerAction;
use App\Services\ContentSeoAnalyzer;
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
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->hintAction(MediaPickerAction::forPathInput('cover_image', includeSvg: true)),

                                        TextInput::make('promo_video_url')
                                            ->label('Vidéo de présentation (URL embed)')
                                            ->url()
                                            ->maxLength(255),

                                        Placeholder::make('cover_image_preview')
                                            ->label('Aperçu de la couverture')
                                            ->visible(fn (Get $get): bool => filled($get('cover_image')))
                                            ->content(function (Get $get): HtmlString {
                                                $url = app(SeoService::class)->resolveImageUrl((string) $get('cover_image'));
                                                if (! $url) {
                                                    return new HtmlString('');
                                                }

                                                return new HtmlString(
                                                    '<div style="max-width:340px;border-radius:14px;overflow:hidden;border:1px solid rgba(13,17,24,0.1);background:#0d1118;">'
                                                    .'<img src="'.e($url).'" alt="Aperçu couverture formation" style="display:block;width:100%;max-height:190px;object-fit:cover;">'
                                                    .'</div>'
                                                );
                                            })
                                            ->columnSpanFull(),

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
                                                    '<div class="zseo-serp-card">'
                                                    .'<div class="zseo-serp-url">'.$base.' › formations › '.$slug.'</div>'
                                                    .'<div class="zseo-serp-title">'.Str::limit($title, 65).'</div>'
                                                    .'<div class="zseo-serp-desc">'.Str::limit($desc, 165).'</div>'
                                                    .'</div>'
                                                );
                                            }),

                                        Placeholder::make('course_seo_checklist')
                                            ->label('Checklist SEO temps réel')
                                            ->content(function (Get $get): HtmlString {
                                                $report = app(ContentSeoAnalyzer::class)->analyzeCourseData([
                                                    'title' => $get('title'),
                                                    'subtitle' => $get('subtitle'),
                                                    'description' => $get('description'),
                                                    'meta_title' => $get('meta_title'),
                                                    'meta_description' => $get('meta_description'),
                                                    'focus_keyword' => $get('focus_keyword'),
                                                    'cover_image' => $get('cover_image'),
                                                    'og_image' => $get('og_image'),
                                                ]);
                                                $m = $report['metrics'];
                                                $pct = $report['score'];
                                                $badgeTone = $pct >= 75 ? 'is-emerald' : ($pct >= 50 ? 'is-amber' : 'is-rose');
                                                $rows = collect($report['checks'])->map(fn (array $c): string => '<li class="zseo-checklist-li">'.($c['ok'] ? '<span class="zseo-checklist-dot-ok">✓</span>' : '<span class="zseo-checklist-dot-warn">•</span>').'<span>'.e($c['label']).'</span></li>')->implode('');

                                                return new HtmlString(
                                                    '<div class="zseo-checklist-card">'
                                                    .'<div class="zseo-checklist-head"><span class="zseo-checklist-label">Score SEO · '.e($report['grade']).'</span><span class="zseo-pill '.$badgeTone.'">'.$pct.'% ('.$report['passed_count'].'/'.$report['total_count'].')</span></div>'
                                                    .'<div class="zseo-progress" style="margin-top:0;"><div class="zseo-progress-bar '.$badgeTone.'" style="width: '.$pct.'%;"></div></div>'
                                                    .'<ul class="zseo-checklist-ul">'.$rows.'</ul>'
                                                    .'<p class="zseo-muted-note">'.$m['words'].' mots · '.$m['internal_count'].' lien(s) interne(s) · '.$m['external_count'].' lien(s) externe(s)</p>'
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
                                            ->maxSize(10240)
                                            ->hintAction(MediaPickerAction::forFileUpload('og_image')),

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
