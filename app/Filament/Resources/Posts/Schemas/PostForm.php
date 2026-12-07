<?php

namespace App\Filament\Resources\Posts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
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
                        Tab::make('Rédaction')
                            ->icon(Heroicon::OutlinedPencilSquare)
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->label('Titre de l’article')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                                if (blank($get('slug'))) {
                                                    $set('slug', Str::slug((string) $state));
                                                }
                                                if (blank($get('meta_title')) && filled($state)) {
                                                    $set('meta_title', $state.' | Zayn LONDJI');
                                                }
                                            }),

                                        TextInput::make('slug')
                                            ->label('Slug URL')
                                            ->prefix('/blog/')
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(255),
                                    ]),

                                Textarea::make('excerpt')
                                    ->label('Chapô / Résumé accrocheur')
                                    ->placeholder('2 à 3 phrases qui donnent envie de lire l’article (affiché dans la liste et en tête d’article)…')
                                    ->rows(3)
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

                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('reading_time_minutes')
                                            ->label('Temps de lecture (min)')
                                            ->numeric()
                                            ->default(5)
                                            ->minValue(1)
                                            ->suffix('min')
                                            ->helperText('Calculé automatiquement (~200 mots/min).'),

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
                                    ]),
                            ]),

                        Tab::make('Médias & Classement')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->schema([
                                Section::make('Image de couverture')
                                    ->columns(2)
                                    ->schema([
                                        FileUpload::make('cover_image')
                                            ->label('Image principale (16:9 recommandé)')
                                            ->image()
                                            ->imageEditor()
                                            ->disk('public')
                                            ->directory('blog/covers')
                                            ->maxSize(10240)
                                            ->visibility('public'),

                                        TextInput::make('cover_image_alt')
                                            ->label('Texte alternatif (Alt SEO & accessibilité)')
                                            ->placeholder('Décrivez brièvement l’image…')
                                            ->maxLength(255),
                                    ]),

                                Section::make('Catégorisation & Publication')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('category')
                                            ->label('Catégorie')
                                            ->default('Stratégie & Acquisition')
                                            ->datalist([
                                                'Stratégie & Acquisition',
                                                'IA & Automatisation',
                                                'Systèmes & Outils',
                                                'SEO & Croissance',
                                                'Motion & Branding',
                                            ])
                                            ->required()
                                            ->maxLength(100),

                                        DateTimePicker::make('published_at')
                                            ->label('Date & heure de publication')
                                            ->default(now()),

                                        TagsInput::make('tags')
                                            ->label('Tags thématiques')
                                            ->placeholder('Ajouter un tag (ex. SEO, Laravel, IA)…')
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
                                            ->label('Nombre de paragraphes gratuits avant le paywall')
                                            ->numeric()
                                            ->default(2)
                                            ->minValue(1)
                                            ->maxValue(8)
                                            ->visible(fn (Get $get): bool => (bool) $get('is_premium')),
                                    ]),
                            ]),

                        Tab::make('SEO & Mots-clés')
                            ->icon(Heroicon::OutlinedMagnifyingGlass)
                            ->schema([
                                Section::make('Ciblage sémantique & Mots-clés')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('focus_keyword')
                                            ->label('Mot-clé principal (Focus Keyword)')
                                            ->placeholder('ex. automatisation ia entreprise')
                                            ->maxLength(140),

                                        TagsInput::make('seo_keywords')
                                            ->label('Mots-clés secondaires / champ lexical')
                                            ->placeholder('Ajouter un mot-clé et appuyer sur Entrée'),
                                    ]),

                                Section::make('Balises Méta & Réseaux Sociaux (OpenGraph)')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('meta_title')
                                            ->label('Meta Title (50–60 caractères conseillés)')
                                            ->maxLength(255)
                                            ->columnSpanFull(),

                                        Textarea::make('meta_description')
                                            ->label('Meta Description (140–160 caractères conseillés)')
                                            ->maxLength(320)
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        TextInput::make('canonical_url')
                                            ->label('URL Canonique (optionnel)')
                                            ->url()
                                            ->placeholder('Laissez vide pour utiliser l’URL par défaut de l’article'),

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
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
