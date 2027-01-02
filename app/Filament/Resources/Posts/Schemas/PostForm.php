<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Filament\Support\MediaPickerAction;
use App\Services\ContentSeoAnalyzer;
use App\Services\SeoService;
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
                                    ->hintAction(MediaPickerAction::forMarkdownInsert('content_markdown'))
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
                                    ->label('Indicateurs rédactionnels & SEO en direct')
                                    ->content(function (Get $get): HtmlString {
                                        $report = app(ContentSeoAnalyzer::class)->analyzePostData([
                                            'title' => $get('title'),
                                            'slug' => $get('slug'),
                                            'excerpt' => $get('excerpt'),
                                            'content_markdown' => $get('content_markdown'),
                                            'meta_title' => $get('meta_title'),
                                            'meta_description' => $get('meta_description'),
                                            'focus_keyword' => $get('focus_keyword'),
                                            'cover_image' => $get('cover_image'),
                                            'cover_image_alt' => $get('cover_image_alt'),
                                        ]);
                                        $m = $report['metrics'];
                                        $kw = trim((string) ($get('focus_keyword') ?? ''));
                                        $kwPill = $kw !== ''
                                            ? '<span class="zseo-metric-pill">Mot-clé : '.$report['keyword_count'].'× ('.$report['keyword_density'].'%)</span>'
                                            : '';

                                        return new HtmlString(
                                            '<div class="zseo-metrics-bar">'
                                            .'<span class="zseo-metric-pill">'.$m['words'].' mots</span>'
                                            .'<span class="zseo-metric-pill">~'.$m['reading_minutes'].' min de lecture</span>'
                                            .'<span class="zseo-metric-pill">'.$m['h2_count'].' H2 · '.$m['h3_count'].' H3</span>'
                                            .'<span class="zseo-metric-pill">'.$m['internal_count'].' lien(s) interne(s)</span>'
                                            .'<span class="zseo-metric-pill">'.$m['external_count'].' lien(s) externe(s)</span>'
                                            .'<span class="zseo-metric-pill">'.$m['images_count'].' image(s)</span>'
                                            .$kwPill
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
                                            ->hintAction(MediaPickerAction::forFileUpload('cover_image', autoAltField: 'cover_image_alt'))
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
                                                $seo = app(SeoService::class);
                                                $title = e($get('meta_title') ?: ($get('title') ?: 'Titre de votre article | Zayn LONDJI'));
                                                $slug = e($get('slug') ?: 'slug-de-votre-article');
                                                $desc = e($get('meta_description') ?: ($get('excerpt') ?: 'Rédigez une meta description claire (120–160 caractères) pour maximiser votre taux de clic dans Google.'));
                                                $base = e($seo->baseUrl());

                                                return new HtmlString(
                                                    '<div class="zseo-serp-card">'
                                                    .'<div class="zseo-serp-url">'.$base.' › blog › '.$slug.'</div>'
                                                    .'<div class="zseo-serp-title">'.Str::limit($title, 65).'</div>'
                                                    .'<div class="zseo-serp-desc">'.Str::limit($desc, 165).'</div>'
                                                    .'</div>'
                                                );
                                            }),

                                        Placeholder::make('seo_checklist')
                                            ->label('Checklist SEO temps réel')
                                            ->content(function (Get $get): HtmlString {
                                                $report = app(ContentSeoAnalyzer::class)->analyzePostData([
                                                    'title' => $get('title'),
                                                    'slug' => $get('slug'),
                                                    'excerpt' => $get('excerpt'),
                                                    'content_markdown' => $get('content_markdown'),
                                                    'meta_title' => $get('meta_title'),
                                                    'meta_description' => $get('meta_description'),
                                                    'focus_keyword' => $get('focus_keyword'),
                                                    'cover_image' => $get('cover_image'),
                                                    'cover_image_alt' => $get('cover_image_alt'),
                                                ]);

                                                $pct = $report['score'];
                                                $badgeTone = $pct >= 80 ? 'is-emerald' : ($pct >= 50 ? 'is-amber' : 'is-rose');

                                                $rows = collect($report['checks'])->map(function (array $c): string {
                                                    $dot = $c['ok'] ? '<span class="zseo-checklist-dot-ok">✓</span>' : '<span class="zseo-checklist-dot-warn">•</span>';

                                                    return '<li class="zseo-checklist-li">'.$dot.'<span>'.e($c['label']).'</span></li>';
                                                })->implode('');

                                                $densityInfo = filled($get('focus_keyword'))
                                                    ? '<p class="zseo-muted-note">Densité mot-clé : '.$report['keyword_count'].' occurrence(s) ('.$report['keyword_density'].'%).</p>'
                                                    : '';

                                                return new HtmlString(
                                                    '<div class="zseo-checklist-card">'
                                                    .'<div class="zseo-checklist-head"><span class="zseo-checklist-label">Score SEO · '.e($report['grade']).'</span><span class="zseo-pill '.$badgeTone.'">'.$pct.'% ('.$report['passed_count'].'/'.$report['total_count'].')</span></div>'
                                                    .'<div class="zseo-progress" style="margin-top:0;"><div class="zseo-progress-bar '.$badgeTone.'" style="width: '.$pct.'%;"></div></div>'
                                                    .'<ul class="zseo-checklist-ul">'.$rows.'</ul>'
                                                    .$densityInfo
                                                    .'</div>'
                                                );
                                            }),
                                    ]),

                                Section::make('Maillage interne & Liens détectés')
                                    ->description('Visualisez tous les liens internes et externes présents dans l’article et copiez en 1 clic des suggestions de maillage pertinentes.')
                                    ->columns(2)
                                    ->schema([
                                        Placeholder::make('detected_links_overview')
                                            ->label('Liens détectés dans le contenu')
                                            ->content(function (Get $get): HtmlString {
                                                $links = app(ContentSeoAnalyzer::class)->analyzeLinks((string) ($get('content_markdown') ?? ''));

                                                $internalHtml = '';
                                                if ($links['internal_count'] === 0) {
                                                    $internalHtml = '<p class="zseo-muted-note">Aucun lien interne détecté. Ajoutez au moins 1 lien vers un article, une étude de cas ou une page service.</p>';
                                                } else {
                                                    $rows = collect($links['internal_links'])->map(fn (array $l): string => '<div class="zseo-link-item">'
                                                        .'<div class="zseo-link-body">'
                                                        .'<span class="zseo-link-anchor">'.e($l['anchor']).'</span>'
                                                        .'<span class="zseo-link-url">'.e($l['url']).'</span>'
                                                        .'</div>'
                                                        .'<span class="zseo-pill is-emerald">Interne</span>'
                                                        .'</div>'
                                                    )->implode('');
                                                    $internalHtml = '<div class="zseo-link-list">'.$rows.'</div>';
                                                }

                                                $externalHtml = '';
                                                if ($links['external_count'] === 0) {
                                                    $externalHtml = '<p class="zseo-muted-note">Aucun lien externe détecté (source officielle ou référence).</p>';
                                                } else {
                                                    $rows = collect($links['external_links'])->map(fn (array $l): string => '<div class="zseo-link-item">'
                                                        .'<div class="zseo-link-body">'
                                                        .'<span class="zseo-link-anchor">'.e($l['anchor']).'</span>'
                                                        .'<span class="zseo-link-url">'.e($l['host']).'</span>'
                                                        .'</div>'
                                                        .'<span class="zseo-pill is-blue">Externe</span>'
                                                        .'</div>'
                                                    )->implode('');
                                                    $externalHtml = '<div class="zseo-link-list">'.$rows.'</div>';
                                                }

                                                return new HtmlString(
                                                    '<div class="zseo-checklist-card">'
                                                    .'<div class="zseo-checklist-head"><span class="zseo-checklist-label">Maillage interne</span><span class="zseo-pill '.($links['internal_count'] > 0 ? 'is-emerald' : 'is-amber').'">'.$links['internal_count'].'</span></div>'
                                                    .$internalHtml
                                                    .'<div class="zseo-checklist-head" style="margin-top:0.5rem;"><span class="zseo-checklist-label">Liens externes</span><span class="zseo-pill '.($links['external_count'] > 0 ? 'is-blue' : 'is-info').'">'.$links['external_count'].'</span></div>'
                                                    .$externalHtml
                                                    .'</div>'
                                                );
                                            }),

                                        Placeholder::make('internal_link_suggestions')
                                            ->label('Propositions de maillage interne (1 clic)')
                                            ->content(function (Get $get): HtmlString {
                                                $slug = trim((string) ($get('slug') ?? ''));
                                                $exclude = $slug !== '' ? '/blog/'.$slug : null;
                                                $tags = is_array($get('tags')) ? array_values($get('tags')) : [];

                                                $suggestions = app(ContentSeoAnalyzer::class)->suggestInternalLinks(
                                                    title: (string) ($get('title') ?? ''),
                                                    content: (string) ($get('content_markdown') ?? ''),
                                                    category: (string) ($get('category') ?? ''),
                                                    tags: $tags,
                                                    focusKeyword: (string) ($get('focus_keyword') ?? ''),
                                                    excludePath: $exclude,
                                                    limit: 6,
                                                );

                                                if ($suggestions === []) {
                                                    return new HtmlString('<div class="zseo-checklist-card"><p class="zseo-muted-note">Ajoutez un titre ou du contenu pour générer des propositions de liens internes.</p></div>');
                                                }

                                                $rows = collect($suggestions)->map(function (array $s): string {
                                                    $mdJson = e(json_encode($s['markdown'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                                                    $right = $s['already_linked']
                                                        ? '<span class="zseo-pill is-emerald">Déjà lié ✓</span>'
                                                        : '<button type="button" class="zseo-copy-btn" x-data="{ ok: false }" @click="navigator.clipboard?.writeText('.$mdJson.'); ok = true; setTimeout(() => ok = false, 1600)" x-text="ok ? \'Copié !\' : \'Copier\'">Copier</button>';

                                                    return '<div class="zseo-link-item">'
                                                        .'<div class="zseo-link-body">'
                                                        .'<div class="zseo-issue-meta"><span class="zseo-cat-chip">'.e($s['type']).'</span><span class="zseo-link-url">'.e($s['url']).'</span></div>'
                                                        .'<span class="zseo-link-anchor">'.e($s['title']).'</span>'
                                                        .'<span class="zseo-link-url">'.e($s['reason']).'</span>'
                                                        .'</div>'
                                                        .$right
                                                        .'</div>';
                                                })->implode('');

                                                return new HtmlString(
                                                    '<div class="zseo-checklist-card">'
                                                    .'<p class="zseo-muted-note">Optionnel : cliquez sur « Copier » pour récupérer le lien Markdown prêt à coller dans votre rédaction.</p>'
                                                    .'<div class="zseo-link-list">'.$rows.'</div>'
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
                                            ->visibility('public')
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
