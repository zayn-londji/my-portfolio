<?php

namespace App\Filament\Resources\CaseStudies\Schemas;

use App\Filament\Support\MediaPickerAction;
use App\Services\ContentSeoAnalyzer;
use App\Services\SeoService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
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

class CaseStudyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Studio Étude de cas')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Projet & Contenu')
                            ->icon(Heroicon::OutlinedBriefcase)
                            ->schema([
                                Section::make('Projet & Client')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->label('Titre')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(fn (Set $set, Get $get, ?string $state) => blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null),

                                        TextInput::make('slug')
                                            ->label('Slug URL')
                                            ->prefix('/etudes-de-cas/')
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(255),

                                        TextInput::make('client_name')
                                            ->label('Client')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true),

                                        TextInput::make('industry')
                                            ->label('Secteur d’activité')
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('category')
                                            ->label('Catégorie')
                                            ->required()
                                            ->maxLength(120),

                                        TextInput::make('timeline')
                                            ->label('Format / Durée')
                                            ->maxLength(120),

                                        TextInput::make('role')
                                            ->label('Rôle / Périmètre')
                                            ->placeholder('Ex. Stratégie digitale, SEO, Ads & ERP Laravel')
                                            ->maxLength(180),

                                        TextInput::make('location')
                                            ->label('Zone / Pays')
                                            ->placeholder('Ex. Cameroun & Afrique centrale')
                                            ->maxLength(120),

                                        Textarea::make('summary')
                                            ->label('Résumé')
                                            ->required()
                                            ->rows(3)
                                            ->live(onBlur: true)
                                            ->columnSpanFull(),

                                        MarkdownEditor::make('challenge')
                                            ->label('01 · Contexte & Défi (Markdown)')
                                            ->toolbarButtons([
                                                ['bold', 'italic', 'strike', 'link'],
                                                ['heading', 'blockquote'],
                                                ['bulletList', 'orderedList'],
                                                ['undo', 'redo'],
                                            ])
                                            ->live(onBlur: true)
                                            ->columnSpanFull(),

                                        MarkdownEditor::make('solution')
                                            ->label('02 · Stratégie & Déploiement (Markdown)')
                                            ->toolbarButtons([
                                                ['bold', 'italic', 'strike', 'link'],
                                                ['heading', 'blockquote'],
                                                ['bulletList', 'orderedList'],
                                                ['undo', 'redo'],
                                            ])
                                            ->live(onBlur: true)
                                            ->columnSpanFull(),

                                        MarkdownEditor::make('results')
                                            ->label('03 · Résultats, Impact & Enseignements (Markdown)')
                                            ->toolbarButtons([
                                                ['bold', 'italic', 'strike', 'link'],
                                                ['heading', 'blockquote'],
                                                ['bulletList', 'orderedList'],
                                                ['undo', 'redo'],
                                            ])
                                            ->live(onBlur: true)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Étapes clés, Livrables & Stack')
                                    ->schema([
                                        Repeater::make('key_steps')
                                            ->label('Étapes clés / Piliers déployés (optionnel)')
                                            ->schema([
                                                TextInput::make('title')
                                                    ->label('Titre de l’étape')
                                                    ->required(),
                                                Textarea::make('detail')
                                                    ->label('Détail concret')
                                                    ->rows(2)
                                                    ->required(),
                                            ])
                                            ->columns(1)
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->live(onBlur: true),

                                        TagsInput::make('deliverables')
                                            ->label('Livrables'),

                                        TagsInput::make('tools')
                                            ->label('Stack & Outils mobilisés'),

                                        Repeater::make('metrics')
                                            ->label('Métriques & Résultats')
                                            ->schema([
                                                TextInput::make('value')->label('Valeur')->required(),
                                                TextInput::make('suffix')->label('Suffixe (%, x, +…)'),
                                                TextInput::make('label')->label('Libellé')->required(),
                                            ])
                                            ->columns(3)
                                            ->defaultItems(0),
                                    ]),
                            ]),

                        Tab::make('Médias & Affichage')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->schema([
                                Section::make('Médias')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cover_image')
                                            ->label('Image de couverture')
                                            ->helperText('Chemin local (ex. /images/mockups/drilcon-group.webp) ou URL complète.')
                                            ->live(onBlur: true)
                                            ->hintAction(MediaPickerAction::forPathInput('cover_image', includeSvg: true)),
                                        TextInput::make('website_url')->label('Site web')->url(),
                                        TextInput::make('video_url')->label('Vidéo')->url()->columnSpanFull(),

                                        Repeater::make('gallery')
                                            ->label('Galerie de preuves visuelles (captures, écrans, résultats)')
                                            ->schema([
                                                TextInput::make('image')
                                                    ->label('Chemin ou URL image')
                                                    ->required()
                                                    ->hintAction(MediaPickerAction::forPathInput('image', includeSvg: true, actionName: 'pickMedia_gallery_image', autoAltField: 'alt')),
                                                TextInput::make('caption')
                                                    ->label('Légende (optionnel)'),
                                                TextInput::make('alt')
                                                    ->label('Texte Alt SEO (optionnel)'),
                                            ])
                                            ->columns(3)
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Témoignage client (optionnel)')
                                    ->columns(2)
                                    ->schema([
                                        Textarea::make('quote_text')
                                            ->label('Citation client')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                        TextInput::make('quote_author')
                                            ->label('Auteur du témoignage'),
                                        TextInput::make('quote_role')
                                            ->label('Fonction / Entreprise'),
                                        TextInput::make('quote_avatar')
                                            ->label('Avatar (optionnel)')
                                            ->helperText('Laisser vide pour afficher un badge initiales sobre.')
                                            ->hintAction(MediaPickerAction::forPathInput('quote_avatar', includeSvg: true))
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Affichage & Page d’accueil')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('show_on_home')
                                            ->label('Afficher sur la page d’accueil')
                                            ->default(false),
                                        Toggle::make('is_featured')
                                            ->label('Vedette grand Bento Accueil')
                                            ->helperText('Une seule étude de cas est affichée dans le grand bloc Bento.')
                                            ->default(false),
                                        Toggle::make('is_hero_featured')
                                            ->label('Carte flottante du Hero Accueil')
                                            ->helperText('Une seule étude de cas apparaît dans le Hero.')
                                            ->default(false),
                                        TextInput::make('hero_badge')
                                            ->label('Badge carte Hero')
                                            ->placeholder('ex. Étude de cas, Nouveau projet…')
                                            ->maxLength(80),
                                        TextInput::make('sort_order')
                                            ->label('Ordre d’affichage')
                                            ->numeric()
                                            ->default(0),
                                        DateTimePicker::make('published_at')
                                            ->label('Publié le')
                                            ->default(now()),
                                    ]),
                            ]),

                        Tab::make('SEO & Aperçu SERP')
                            ->icon(Heroicon::OutlinedMagnifyingGlass)
                            ->schema([
                                Section::make('Aperçu Google (SERP) & Analyse SEO en direct')
                                    ->columns(2)
                                    ->schema([
                                        Placeholder::make('case_serp_preview')
                                            ->label('Aperçu résultat Google')
                                            ->content(function (Get $get): HtmlString {
                                                $client = $get('client_name') ?: 'Client';
                                                $title = e($get('meta_title') ?: ($client.' — Étude de cas | Zayn LONDJI'));
                                                $slug = e($get('slug') ?: 'etude-de-cas');
                                                $desc = e($get('meta_description') ?: ($get('summary') ?: 'Rédigez une meta description claire (125–160 caractères).'));
                                                $base = e(app(SeoService::class)->baseUrl());

                                                return new HtmlString(
                                                    '<div class="zseo-serp-card">'
                                                    .'<div class="zseo-serp-url">'.$base.' › etudes-de-cas › '.$slug.'</div>'
                                                    .'<div class="zseo-serp-title">'.Str::limit($title, 65).'</div>'
                                                    .'<div class="zseo-serp-desc">'.Str::limit($desc, 165).'</div>'
                                                    .'</div>'
                                                );
                                            }),

                                        Placeholder::make('case_seo_checklist')
                                            ->label('Checklist SEO temps réel')
                                            ->content(function (Get $get): HtmlString {
                                                $report = app(ContentSeoAnalyzer::class)->analyzeCaseStudyData([
                                                    'client_name' => $get('client_name'),
                                                    'summary' => $get('summary'),
                                                    'challenge' => $get('challenge'),
                                                    'solution' => $get('solution'),
                                                    'results' => $get('results'),
                                                    'key_steps' => $get('key_steps'),
                                                    'website_url' => $get('website_url'),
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
                                            ->directory('case-studies/og')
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
