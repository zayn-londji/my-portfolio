<?php

namespace App\Filament\Resources\Posts\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Studio Article')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        /* =====================================================
                         * TAB 1 : RÉDACTION
                         * ===================================================== */
                        Tab::make('Rédaction')
                            ->icon(Heroicon::OutlinedPencilSquare)
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->label('Titre de l’article (H1)')
                                            ->placeholder('Ex. Comment bâtir un système SEO rentable en 2026')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                                if (blank($get('slug'))) {
                                                    $set('slug', Str::slug((string) $state));
                                                }
                                                if (blank($get('meta_title')) && filled($state)) {
                                                    $set('meta_title', Str::limit($state, 46, '').' | Zayn LONDJI');
                                                }
                                            }),

                                        TextInput::make('slug')
                                            ->label('Slug URL')
                                            ->prefix('/blog/')
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(255)
                                            ->suffixAction(
                                                Action::make('regenerateSlug')
                                                    ->icon(Heroicon::OutlinedArrowPath)
                                                    ->tooltip('Régénérer depuis le titre')
                                                    ->action(function (Set $set, Get $get): void {
                                                        $set('slug', Str::slug((string) $get('title')));
                                                    })
                                            ),
                                    ]),

                                TextInput::make('subtitle')
                                    ->label('Sous-titre éditorial (optionnel)')
                                    ->placeholder('Une phrase courte qui précise l’angle ou la promesse de l’article…')
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Textarea::make('excerpt')
                                    ->label('Chapô / Résumé accrocheur')
                                    ->placeholder('2 à 3 phrases affichées dans la liste des articles et en introduction…')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->hintAction(
                                        Action::make('autoExcerpt')
                                            ->label('Extraire du texte')
                                            ->icon(Heroicon::OutlinedSparkles)
                                            ->action(function (Set $set, Get $get): void {
                                                $plain = trim(strip_tags(Str::markdown((string) $get('content_markdown'))));
                                                if ($plain !== '') {
                                                    $set('excerpt', Str::limit(preg_replace('/\s+/', ' ', $plain), 210));
                                                }
                                            })
                                    )
                                    ->columnSpanFull(),

                                MarkdownEditor::make('content_markdown')
                                    ->label('Corps de l’article (Markdown enrichi · Glisser-déposer d’images actif)')
                                    ->required()
                                    ->fileAttachmentsDisk('public')
                                    ->fileAttachmentsDirectory('blog/attachments')
                                    ->fileAttachmentsMaxSize(10240)
                                    ->toolbarButtons([
                                        ['bold', 'italic', 'strike', 'link'],
                                        ['heading', 'blockquote', 'codeBlock'],
                                        ['bulletList', 'orderedList', 'table'],
                                        ['attachFiles'],
                                        ['undo', 'redo'],
                                    ])
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                                        $words = str_word_count(strip_tags((string) $state));
                                        if ($words > 0) {
                                            $set('reading_time_minutes', max(1, (int) ceil($words / 200)));
                                        }
                                    })
                                    ->columnSpanFull(),

                                Placeholder::make('content_live_metrics')
                                    ->label('Indicateurs rédactionnels en direct')
                                    ->content(function (Get $get): HtmlString {
                                        $md = (string) ($get('content_markdown') ?? '');
                                        $words = str_word_count(strip_tags($md));
                                        $minutes = max(1, (int) ceil($words / 200));
                                        $h2Count = preg_match_all('/^##\s+/m', $md);
                                        $h3Count = preg_match_all('/^###\s+/m', $md);
                                        $linksCount = preg_match_all('/\[[^\]]+\]\([^)]+\)/', $md);

                                        return new HtmlString(
                                            '<div class="flex flex-wrap items-center gap-3 text-xs">'
                                            .'<span class="px-3 py-1 rounded-full bg-gray-100 dark:bg-gray-800 font-semibold">'.$words.' mots</span>'
                                            .'<span class="px-3 py-1 rounded-full bg-gray-100 dark:bg-gray-800 font-semibold">~'.$minutes.' min de lecture</span>'
                                            .'<span class="px-3 py-1 rounded-full bg-gray-100 dark:bg-gray-800 font-semibold">'.$h2Count.' H2 · '.$h3Count.' H3</span>'
                                            .'<span class="px-3 py-1 rounded-full bg-gray-100 dark:bg-gray-800 font-semibold">'.$linksCount.' lien(s)</span>'
                                            .'</div>'
                                        );
                                    })
                                    ->columnSpanFull(),

                                Grid::make(4)
                                    ->schema([
                                        TextInput::make('reading_time_minutes')
                                            ->label('Temps de lecture')
                                            ->numeric()
                                            ->default(5)
                                            ->minValue(1)
                                            ->suffix('min'),

                                        Select::make('author_id')
                                            ->label('Auteur')
                                            ->relationship('author', 'name')
                                            ->default(fn () => auth()->id())
                                            ->searchable()
                                            ->preload(),

                                        Select::make('status')
                                            ->label('Statut')
                                            ->options([
                                                'draft' => 'Brouillon',
                                                'published' => 'Publié',
                                            ])
                                            ->default('published')
                                            ->required(),

                                        Toggle::make('show_toc')
                                            ->label('Sommaire auto (H2/H3)')
                                            ->default(true)
                                            ->inline(false),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 2 : ENRICHISSEMENT (POINTS CLÉS, FAQ & CTA)
                         * ===================================================== */
                        Tab::make('Points clés, FAQ & CTA')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                Section::make('Points clés à retenir (« En bref »)')
                                    ->description('Affiché en encadré clair en haut de l’article pour les lecteurs pressés et les Featured Snippets Google.')
                                    ->schema([
                                        Repeater::make('key_takeaways')
                                            ->label('Points clés')
                                            ->simple(
                                                TextInput::make('point')
                                                    ->placeholder('Ex. Toujours structurer son SEO local avant d’investir en Google Ads.')
                                                    ->required()
                                            )
                                            ->addActionLabel('Ajouter un point clé')
                                            ->reorderable()
                                            ->defaultItems(0)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('FAQ intégrée à l’article (Accordéon + JSON-LD FAQPage)')
                                    ->description('Chaque question/réponse s’affiche en accordéon en bas d’article et est injectée en données structurées Schema.org.')
                                    ->schema([
                                        Repeater::make('faq_items')
                                            ->label('Questions fréquentes')
                                            ->schema([
                                                TextInput::make('question')
                                                    ->label('Question')
                                                    ->placeholder('Ex. Combien de temps faut-il pour voir les premiers résultats SEO ?')
                                                    ->required(),
                                                Textarea::make('answer')
                                                    ->label('Réponse')
                                                    ->rows(2)
                                                    ->required(),
                                            ])
                                            ->addActionLabel('Ajouter une question FAQ')
                                            ->collapsible()
                                            ->reorderable()
                                            ->defaultItems(0)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Conversion & Maillage interne (Fin d’article)')
                                    ->description('Reliez l’article à une de vos formations ou affichez un appel à l’action personnalisé.')
                                    ->columns(2)
                                    ->schema([
                                        Select::make('related_course_id')
                                            ->label('Formation recommandée (optionnel)')
                                            ->relationship('relatedCourse', 'title')
                                            ->searchable()
                                            ->preload()
                                            ->placeholder('Aucune formation liée')
                                            ->columnSpanFull(),

                                        TextInput::make('cta_title')
                                            ->label('Titre du bloc CTA personnalisé')
                                            ->placeholder('Ex. Besoin d’auditer votre site ou vos automatisations ?')
                                            ->maxLength(255),

                                        TextInput::make('cta_button_label')
                                            ->label('Texte du bouton CTA')
                                            ->placeholder('Ex. Réserver un échange de 30 min')
                                            ->maxLength(120),

                                        Textarea::make('cta_description')
                                            ->label('Description du CTA')
                                            ->rows(2)
                                            ->placeholder('1 à 2 phrases pour inciter au passage à l’action…'),

                                        TextInput::make('cta_button_url')
                                            ->label('Lien du bouton CTA')
                                            ->placeholder('/contact ou https://...')
                                            ->maxLength(500),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 3 : MÉDIAS & CLASSEMENT
                         * ===================================================== */
                        Tab::make('Médias & Classement')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->schema([
                                Section::make('Image de couverture & Vidéo associée')
                                    ->columns(2)
                                    ->schema([
                                        FileUpload::make('cover_image')
                                            ->label('Image principale (16:9 recommandé)')
                                            ->image()
                                            ->imageEditor()
                                            ->imageEditorAspectRatios(['16:9', '4:3', null])
                                            ->disk('public')
                                            ->directory('blog/covers')
                                            ->maxSize(10240)
                                            ->visibility('public')
                                            ->live(),

                                        Grid::make(1)
                                            ->schema([
                                                TextInput::make('cover_image_alt')
                                                    ->label('Texte alternatif (Alt SEO & accessibilité)')
                                                    ->placeholder('Décrivez précisément l’image avec votre mot-clé si pertinent…')
                                                    ->maxLength(255)
                                                    ->live(onBlur: true),

                                                TextInput::make('cover_image_caption')
                                                    ->label('Légende sous l’image (optionnel)')
                                                    ->placeholder('Ex. Architecture d’un workflow MCP connecté à Laravel')
                                                    ->maxLength(255),

                                                TextInput::make('video_embed_url')
                                                    ->label('Vidéo associée (YouTube, Vimeo ou lien MP4)')
                                                    ->url()
                                                    ->placeholder('https://www.youtube.com/watch?v=...')
                                                    ->maxLength(500),
                                            ]),
                                    ]),

                                Section::make('Catégorisation & Publication')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('category')
                                            ->label('Catégorie')
                                            ->default('Stratégie & Acquisition')
                                            ->datalist([
                                                'Stratégie & Acquisition',
                                                'SEO & SEA',
                                                'Développement WordPress & Laravel',
                                                'IA & Automatisation',
                                                'Data & Analytics',
                                                'Motion Design & Vidéo IA',
                                            ])
                                            ->required()
                                            ->maxLength(100),

                                        DateTimePicker::make('published_at')
                                            ->label('Date & heure de publication')
                                            ->default(now()),

                                        TagsInput::make('tags')
                                            ->label('Tags thématiques')
                                            ->placeholder('Ajouter un tag (ex. SEO, WordPress, Laravel, MCP)…')
                                            ->columnSpanFull(),

                                        Toggle::make('is_featured')
                                            ->label('Mettre cet article à la une')
                                            ->default(false),

                                        TextInput::make('published_via')
                                            ->label('Source de publication')
                                            ->default('manual')
                                            ->disabled()
                                            ->dehydrated(false),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 4 : MONÉTISATION (PREMIUM)
                         * ===================================================== */
                        Tab::make('Monétisation (Premium)')
                            ->icon(Heroicon::OutlinedCurrencyEuro)
                            ->schema([
                                Section::make('Paywall & Double tarification EUR / XAF')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('is_premium')
                                            ->label('Activer le Paywall (Dossier Premium)')
                                            ->helperText('Les visiteurs non acheteurs ne verront que l’aperçu gratuit.')
                                            ->live()
                                            ->default(false)
                                            ->columnSpanFull(),

                                        TextInput::make('price_cents')
                                            ->label('Prix en Euros (EUR)')
                                            ->numeric()
                                            ->suffix('€')
                                            ->default(0)
                                            ->visible(fn (Get $get): bool => (bool) $get('is_premium'))
                                            ->formatStateUsing(fn (?int $state): float => $state ? $state / 100 : 0)
                                            ->dehydrateStateUsing(fn ($state): int => (int) round(((float) $state) * 100)),

                                        TextInput::make('price_xaf')
                                            ->label('Prix en Francs CFA (XAF)')
                                            ->numeric()
                                            ->suffix('FCFA')
                                            ->default(0)
                                            ->visible(fn (Get $get): bool => (bool) $get('is_premium')),

                                        TextInput::make('preview_paragraphs')
                                            ->label('Paragraphes gratuits avant le paywall')
                                            ->numeric()
                                            ->default(2)
                                            ->minValue(1)
                                            ->maxValue(8)
                                            ->visible(fn (Get $get): bool => (bool) $get('is_premium')),

                                        TextInput::make('paywall_title')
                                            ->label('Titre d’accroche du Paywall (optionnel)')
                                            ->placeholder('Ex. Débloquez l’architecture complète + les templates')
                                            ->maxLength(255)
                                            ->visible(fn (Get $get): bool => (bool) $get('is_premium')),

                                        Repeater::make('paywall_benefits')
                                            ->label('Ce que le lecteur débloque (liste à puces dans le Paywall)')
                                            ->simple(
                                                TextInput::make('benefit')
                                                    ->placeholder('Ex. Code complet prêt à copier + checklist sécurité')
                                                    ->required()
                                            )
                                            ->addActionLabel('Ajouter un bénéfice')
                                            ->defaultItems(0)
                                            ->visible(fn (Get $get): bool => (bool) $get('is_premium'))
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 5 : SEO, APERÇU SERP & SCHEMA.ORG
                         * ===================================================== */
                        Tab::make('SEO & Aperçu SERP')
                            ->icon(Heroicon::OutlinedMagnifyingGlass)
                            ->schema([
                                Section::make('Aperçu Google (SERP) & Analyse SEO en direct')
                                    ->columns(2)
                                    ->schema([
                                        Placeholder::make('serp_preview')
                                            ->label('Aperçu résultat Google')
                                            ->content(function (Get $get): HtmlString {
                                                $title = e($get('meta_title') ?: ($get('title') ?: 'Titre de votre article | Zayn LONDJI'));
                                                $slug = e($get('slug') ?: 'slug-de-votre-article');
                                                $desc = e($get('meta_description') ?: ($get('excerpt') ?: 'Rédigez une meta description claire (130–160 caractères) pour maximiser votre taux de clic dans Google.'));

                                                return new HtmlString(
                                                    '<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 space-y-1.5">'
                                                    .'<div class="text-xs text-gray-500">https://zaynlondji.com › blog › '.$slug.'</div>'
                                                    .'<div class="text-base font-semibold text-blue-700 dark:text-blue-400 leading-snug">'.Str::limit($title, 65).'</div>'
                                                    .'<div class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">'.Str::limit($desc, 165).'</div>'
                                                    .'</div>'
                                                );
                                            }),

                                        Placeholder::make('seo_checklist')
                                            ->label('Checklist SEO temps réel')
                                            ->content(function (Get $get): HtmlString {
                                                $kw = mb_strtolower(trim((string) ($get('focus_keyword') ?? '')));
                                                $title = (string) ($get('meta_title') ?: $get('title') ?: '');
                                                $slug = (string) ($get('slug') ?? '');
                                                $desc = (string) ($get('meta_description') ?: $get('excerpt') ?: '');
                                                $body = (string) ($get('content_markdown') ?? '');
                                                $words = str_word_count(strip_tags($body));
                                                $hasH2 = (bool) preg_match('/^##\s+/m', $body);
                                                $hasCoverAndAlt = filled($get('cover_image')) && filled($get('cover_image_alt'));

                                                $checks = [
                                                    [
                                                        'ok' => mb_strlen($title) >= 40 && mb_strlen($title) <= 65,
                                                        'label' => 'Meta Title optimal ('.mb_strlen($title).' car. · cible 45–60)',
                                                    ],
                                                    [
                                                        'ok' => mb_strlen($desc) >= 120 && mb_strlen($desc) <= 165,
                                                        'label' => 'Meta Description optimale ('.mb_strlen($desc).' car. · cible 125–160)',
                                                    ],
                                                    [
                                                        'ok' => $kw !== '' && str_contains(mb_strtolower($title), $kw),
                                                        'label' => $kw === '' ? 'Définir un mot-clé principal (Focus Keyword)' : 'Mot-clé présent dans le titre',
                                                    ],
                                                    [
                                                        'ok' => $kw !== '' && (str_contains(mb_strtolower($slug), Str::slug($kw)) || str_contains(mb_strtolower($body), $kw)),
                                                        'label' => 'Mot-clé présent dans le slug ou le corps',
                                                    ],
                                                    [
                                                        'ok' => $hasH2 && $words >= 300,
                                                        'label' => 'Structure H2 + contenu riche ('.$words.' mots)',
                                                    ],
                                                    [
                                                        'ok' => $hasCoverAndAlt,
                                                        'label' => 'Image de couverture + texte Alt SEO renseignés',
                                                    ],
                                                ];

                                                $score = collect($checks)->where('ok', true)->count();
                                                $total = count($checks);
                                                $pct = (int) round(($score / $total) * 100);
                                                $badgeColor = $pct >= 80 ? 'bg-emerald-100 text-emerald-800' : ($pct >= 50 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800');

                                                $rows = collect($checks)->map(function (array $c): string {
                                                    $dot = $c['ok'] ? '<span class="text-emerald-600 font-bold">✓</span>' : '<span class="text-amber-500 font-bold">•</span>';

                                                    return '<li class="flex items-center gap-2 text-xs">'.$dot.'<span>'.e($c['label']).'</span></li>';
                                                })->implode('');

                                                return new HtmlString(
                                                    '<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 space-y-2.5">'
                                                    .'<div class="flex items-center justify-between"><span class="text-xs font-semibold">Score SEO</span><span class="px-2.5 py-0.5 rounded-full text-xs font-bold '.$badgeColor.'">'.$pct.'% ('.$score.'/'.$total.')</span></div>'
                                                    .'<ul class="space-y-1">'.$rows.'</ul>'
                                                    .'</div>'
                                                );
                                            }),
                                    ]),

                                Section::make('Ciblage sémantique & Balises Méta')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('focus_keyword')
                                            ->label('Mot-clé principal (Focus Keyword)')
                                            ->placeholder('ex. automatisation ia entreprise')
                                            ->maxLength(140)
                                            ->live(onBlur: true),

                                        TagsInput::make('seo_keywords')
                                            ->label('Mots-clés secondaires / champ lexical')
                                            ->placeholder('Ajouter un mot-clé et appuyer sur Entrée'),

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

                                        Select::make('schema_type')
                                            ->label('Type de données structurées (Schema.org)')
                                            ->options([
                                                'BlogPosting' => 'BlogPosting (Article de blog — Recommandé)',
                                                'Article' => 'Article (Dossier de fond)',
                                                'HowTo' => 'HowTo (Tutoriel / Guide pratique)',
                                                'NewsArticle' => 'NewsArticle (Actualité)',
                                            ])
                                            ->default('BlogPosting'),

                                        TextInput::make('canonical_url')
                                            ->label('URL Canonique (optionnel)')
                                            ->url()
                                            ->placeholder('Laissez vide pour utiliser l’URL par défaut'),

                                        FileUpload::make('og_image')
                                            ->label('Image de partage social (OpenGraph 1200×630)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('blog/og')
                                            ->maxSize(10240)
                                            ->visibility('public'),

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
