<?php

namespace App\Filament\Resources\CaseStudies\Schemas;

use App\Services\SeoService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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

                                        Textarea::make('summary')
                                            ->label('Résumé')
                                            ->required()
                                            ->rows(3)
                                            ->live(onBlur: true)
                                            ->columnSpanFull(),

                                        Textarea::make('challenge')
                                            ->label('Défi')
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        Textarea::make('solution')
                                            ->label('Solution apportée')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Livrables & Résultats clés')
                                    ->schema([
                                        TagsInput::make('deliverables')
                                            ->label('Livrables'),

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
                                            ->helperText('Chemin local (ex. /images/mockups/drilcon-group.webp) ou URL complète.'),
                                        TextInput::make('website_url')->label('Site web')->url(),
                                        TextInput::make('video_url')->label('Vidéo')->url()->columnSpanFull(),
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
                                                    '<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 space-y-1.5">'
                                                    .'<div class="text-xs text-gray-500">'.$base.' › etudes-de-cas › '.$slug.'</div>'
                                                    .'<div class="text-base font-semibold text-blue-700 dark:text-blue-400 leading-snug">'.Str::limit($title, 65).'</div>'
                                                    .'<div class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">'.Str::limit($desc, 165).'</div>'
                                                    .'</div>'
                                                );
                                            }),

                                        Placeholder::make('case_seo_checklist')
                                            ->label('Checklist SEO temps réel')
                                            ->content(function (Get $get): HtmlString {
                                                $kw = mb_strtolower(trim((string) ($get('focus_keyword') ?? '')));
                                                $title = (string) ($get('meta_title') ?: (($get('client_name') ?: 'Client').' — Étude de cas | Zayn LONDJI'));
                                                $desc = (string) ($get('meta_description') ?: ($get('summary') ?? ''));
                                                $hasCover = filled($get('og_image')) || filled($get('cover_image'));

                                                $checks = [
                                                    ['ok' => mb_strlen($title) >= 35 && mb_strlen($title) <= 65, 'label' => 'Meta Title optimal ('.mb_strlen($title).' car. · cible 45–60)'],
                                                    ['ok' => mb_strlen($desc) >= 110 && mb_strlen($desc) <= 165, 'label' => 'Meta Description optimale ('.mb_strlen($desc).' car. · cible 125–160)'],
                                                    ['ok' => $kw !== '' && str_contains(mb_strtolower($title), $kw), 'label' => $kw === '' ? 'Définir un mot-clé principal (Focus Keyword)' : 'Mot-clé présent dans le Meta Title'],
                                                    ['ok' => $hasCover, 'label' => 'Visuel Open Graph / couverture présent'],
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
                                            ->directory('case-studies/og')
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
