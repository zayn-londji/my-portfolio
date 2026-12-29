<?php

namespace App\Filament\Pages;

use App\Models\Redirect;
use App\Models\SiteSetting;
use App\Services\SeoService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

class SeoManager extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.seo-manager';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'Centre SEO';

    protected static ?string $title = 'Centre de pilotage SEO';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public function mount(): void
    {
        $settings = SiteSetting::allKeyed();

        $this->form->fill([
            'default_meta_title' => $settings['default_meta_title'],
            'default_meta_description' => $settings['default_meta_description'],
            'seo_page_services_title' => $settings['seo_page_services_title'],
            'seo_page_services_description' => $settings['seo_page_services_description'],
            'seo_page_case_studies_title' => $settings['seo_page_case_studies_title'],
            'seo_page_case_studies_description' => $settings['seo_page_case_studies_description'],
            'seo_page_courses_title' => $settings['seo_page_courses_title'],
            'seo_page_courses_description' => $settings['seo_page_courses_description'],
            'seo_page_blog_title' => $settings['seo_page_blog_title'],
            'seo_page_blog_description' => $settings['seo_page_blog_description'],
            'seo_page_about_title' => $settings['seo_page_about_title'],
            'seo_page_about_description' => $settings['seo_page_about_description'],
            'seo_page_contact_title' => $settings['seo_page_contact_title'],
            'seo_page_contact_description' => $settings['seo_page_contact_description'],

            'seo_site_url' => $settings['seo_site_url'],
            'seo_default_og_image' => $settings['seo_default_og_image'],
            'seo_og_image_upload' => null,
            'seo_twitter_handle' => $settings['seo_twitter_handle'],
            'seo_google_verification' => $settings['seo_google_verification'],
            'seo_bing_verification' => $settings['seo_bing_verification'],
            'seo_robots_default' => $settings['seo_robots_default'],

            'seo_schema_job_title' => $settings['seo_schema_job_title'],
            'seo_schema_area_served' => $settings['seo_schema_area_served'],
            'seo_schema_knows_about' => $settings['seo_schema_knows_about'],

            'seo_allow_ai_crawlers' => filter_var($settings['seo_allow_ai_crawlers'], FILTER_VALIDATE_BOOLEAN),
            'seo_enable_llms_txt' => filter_var($settings['seo_enable_llms_txt'], FILTER_VALIDATE_BOOLEAN),
            'seo_robots_extra' => $settings['seo_robots_extra'],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Centre SEO')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        /* =====================================================
                         * TAB 1 : AUDIT & SANTÉ SEO
                         * ===================================================== */
                        Tab::make('Audit & Santé SEO')
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->schema([
                                Placeholder::make('seo_audit_overview')
                                    ->hiddenLabel()
                                    ->content(function (): HtmlString {
                                        $report = app(SeoService::class)->auditReport();
                                        $score = $report['score'];
                                        $scoreColor = match (true) {
                                            $score >= 90 => 'text-emerald-600 dark:text-emerald-400',
                                            $score >= 75 => 'text-blue-600 dark:text-blue-400',
                                            $score >= 55 => 'text-amber-600 dark:text-amber-400',
                                            default => 'text-rose-600 dark:text-rose-400',
                                        };
                                        $badgeBg = match (true) {
                                            $score >= 90 => 'bg-emerald-100 text-emerald-800',
                                            $score >= 75 => 'bg-blue-100 text-blue-800',
                                            $score >= 55 => 'bg-amber-100 text-amber-800',
                                            default => 'bg-rose-100 text-rose-800',
                                        };

                                        $checksHtml = collect($report['checks'])->map(function (array $check): string {
                                            $icon = $check['ok']
                                                ? '<span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">✓</span>'
                                                : '<span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-amber-100 text-amber-700 text-xs font-bold">!</span>';

                                            return '<div class="flex items-start gap-3 py-2.5 border-b border-gray-100 dark:border-gray-800 last:border-0">'
                                                .$icon
                                                .'<div><p class="text-sm font-semibold text-gray-900 dark:text-white">'.e($check['label']).'</p>'
                                                .'<p class="text-xs text-gray-500 dark:text-gray-400">'.e($check['detail']).'</p></div>'
                                                .'</div>';
                                        })->implode('');

                                        $issuesHtml = '';
                                        if (empty($report['issues'])) {
                                            $issuesHtml = '<div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-800 dark:text-emerald-200">Aucune alerte détectée. Votre socle SEO technique et éditorial est propre.</div>';
                                        } else {
                                            $rows = collect($report['issues'])->map(function (array $issue): string {
                                                $sevStyle = match ($issue['severity']) {
                                                    'error' => 'bg-rose-100 text-rose-800',
                                                    'warning' => 'bg-amber-100 text-amber-800',
                                                    default => 'bg-slate-100 text-slate-700',
                                                };
                                                $sevLabel = match ($issue['severity']) {
                                                    'error' => 'Critique',
                                                    'warning' => 'Attention',
                                                    default => 'Conseil',
                                                };
                                                $actionLink = $issue['edit_url']
                                                    ? '<a href="'.e($issue['edit_url']).'" class="text-xs font-semibold text-blue-600 hover:underline whitespace-nowrap">Corriger</a>'
                                                    : '';

                                                return '<tr class="border-b border-gray-100 dark:border-gray-800 last:border-0">'
                                                    .'<td class="py-3 pr-3 align-top"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold '.$sevStyle.'">'.$sevLabel.'</span></td>'
                                                    .'<td class="py-3 pr-3 align-top text-xs font-medium text-gray-500 whitespace-nowrap">'.e($issue['category']).'</td>'
                                                    .'<td class="py-3 pr-3 align-top"><p class="text-sm font-semibold text-gray-900 dark:text-white">'.e($issue['title']).'</p><p class="text-xs text-gray-500 dark:text-gray-400">'.e($issue['detail']).'</p></td>'
                                                    .'<td class="py-3 align-top text-right">'.$actionLink.'</td>'
                                                    .'</tr>';
                                            })->implode('');

                                            $issuesHtml = '<div class="overflow-x-auto"><table class="w-full text-left">'.$rows.'</table></div>';
                                        }

                                        return new HtmlString(
                                            '<div class="space-y-6">'
                                            .'<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">'
                                            .'<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">'
                                            .'<p class="text-xs font-medium text-gray-500">Score santé SEO</p>'
                                            .'<div class="mt-2 flex items-center gap-2"><span class="text-3xl font-bold '.$scoreColor.'">'.$score.'/100</span><span class="px-2 py-0.5 rounded-full text-xs font-semibold '.$badgeBg.'">'.e($report['grade']).'</span></div>'
                                            .'</div>'
                                            .'<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">'
                                            .'<p class="text-xs font-medium text-gray-500">URLs dans le Sitemap</p>'
                                            .'<p class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">'.$report['indexable_urls_count'].'</p>'
                                            .'</div>'
                                            .'<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">'
                                            .'<p class="text-xs font-medium text-gray-500">Redirections actives</p>'
                                            .'<p class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">'.$report['active_redirects_count'].'</p>'
                                            .'</div>'
                                            .'<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">'
                                            .'<p class="text-xs font-medium text-gray-500">Contenus en noindex</p>'
                                            .'<p class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">'.$report['noindex_count'].'</p>'
                                            .'</div>'
                                            .'</div>'
                                            .'<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">'
                                            .'<div class="lg:col-span-5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-5">'
                                            .'<h3 class="text-sm font-bold text-gray-900 dark:text-white mb-2">Contrôles techniques globaux</h3>'
                                            .$checksHtml
                                            .'</div>'
                                            .'<div class="lg:col-span-7 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-5">'
                                            .'<h3 class="text-sm font-bold text-gray-900 dark:text-white mb-2">Alertes &amp; optimisations ('.count($report['issues']).')</h3>'
                                            .$issuesHtml
                                            .'</div>'
                                            .'</div>'
                                            .'</div>'
                                        );
                                    }),
                            ]),

                        /* =====================================================
                         * TAB 2 : PAGES PRINCIPALES (SERP)
                         * ===================================================== */
                        Tab::make('Pages principales (SERP)')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->schema([
                                Section::make('Page d’accueil (/)')
                                    ->schema([
                                        Placeholder::make('home_serp_preview')
                                            ->label('Aperçu Google (SERP)')
                                            ->content(function (Get $get): HtmlString {
                                                $title = e($get('default_meta_title') ?: 'Zayn LONDJI — Acquisition digitale, web & outils métier');
                                                $desc = e($get('default_meta_description') ?: 'Renseignez une meta description claire (120–160 caractères).');
                                                $url = e(app(SeoService::class)->baseUrl().'/');

                                                return new HtmlString(
                                                    '<div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 space-y-1">'
                                                    .'<div class="text-xs text-gray-500">'.$url.'</div>'
                                                    .'<div class="text-base font-semibold text-blue-700 dark:text-blue-400">'.Str::limit($title, 65).'</div>'
                                                    .'<div class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">'.Str::limit($desc, 165).'</div>'
                                                    .'</div>'
                                                );
                                            }),

                                        TextInput::make('default_meta_title')
                                            ->label('Meta Title Accueil (50–60 caractères recommandés)')
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' caractères'),

                                        Textarea::make('default_meta_description')
                                            ->label('Meta Description Accueil (120–160 caractères recommandés)')
                                            ->rows(2)
                                            ->maxLength(320)
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' caractères'),
                                    ]),

                                Section::make('Autres pages fixes')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('seo_page_services_title')
                                            ->label('Meta Title — /services')
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),
                                        Textarea::make('seo_page_services_description')
                                            ->label('Meta Description — /services')
                                            ->rows(2)
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),

                                        TextInput::make('seo_page_case_studies_title')
                                            ->label('Meta Title — /etudes-de-cas')
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),
                                        Textarea::make('seo_page_case_studies_description')
                                            ->label('Meta Description — /etudes-de-cas')
                                            ->rows(2)
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),

                                        TextInput::make('seo_page_courses_title')
                                            ->label('Meta Title — /formations')
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),
                                        Textarea::make('seo_page_courses_description')
                                            ->label('Meta Description — /formations')
                                            ->rows(2)
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),

                                        TextInput::make('seo_page_blog_title')
                                            ->label('Meta Title — /blog')
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),
                                        Textarea::make('seo_page_blog_description')
                                            ->label('Meta Description — /blog')
                                            ->rows(2)
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),

                                        TextInput::make('seo_page_about_title')
                                            ->label('Meta Title — /a-propos')
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),
                                        Textarea::make('seo_page_about_description')
                                            ->label('Meta Description — /a-propos')
                                            ->rows(2)
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),

                                        TextInput::make('seo_page_contact_title')
                                            ->label('Meta Title — /contact')
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),
                                        Textarea::make('seo_page_contact_description')
                                            ->label('Meta Description — /contact')
                                            ->rows(2)
                                            ->live(onBlur: true)
                                            ->helperText(fn (?string $state): string => mb_strlen((string) $state).' car.'),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 3 : OPEN GRAPH, INDEXATION & VÉRIFICATION
                         * ===================================================== */
                        Tab::make('Open Graph & Indexation')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->schema([
                                Section::make('Domaine canonique & Partage social')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('seo_site_url')
                                            ->label('URL canonique principale (optionnel)')
                                            ->placeholder('https://www.zaynlondji.com')
                                            ->helperText('Laissez vide pour utiliser automatiquement APP_URL.')
                                            ->url(),

                                        TextInput::make('seo_twitter_handle')
                                            ->label('Compte X / Twitter (@handle)')
                                            ->placeholder('@zaynlondji'),

                                        Placeholder::make('current_og_preview')
                                            ->label('Image Open Graph actuelle')
                                            ->content(function (Get $get): HtmlString {
                                                $seo = app(SeoService::class);
                                                $current = $seo->resolveImageUrl($get('seo_default_og_image') ?: '/images/brand/og-default.png');

                                                return new HtmlString(
                                                    '<div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-gray-900 max-w-md">'
                                                    .'<img src="'.e((string) $current).'" alt="Aperçu OG" class="w-full h-auto block">'
                                                    .'<div class="px-3 py-2 text-[11px] text-gray-300 bg-gray-900">'.e((string) $current).'</div>'
                                                    .'</div>'
                                                );
                                            })
                                            ->columnSpanFull(),

                                        FileUpload::make('seo_og_image_upload')
                                            ->label('Remplacer l’image OG par défaut (1200×630 recommandé)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('seo')
                                            ->visibility('public')
                                            ->maxSize(5120)
                                            ->helperText('Laissez vide pour conserver l’image OG actuelle.')
                                            ->columnSpanFull(),

                                        TextInput::make('seo_default_og_image')
                                            ->label('Chemin ou URL de l’image OG par défaut')
                                            ->helperText('Mis à jour automatiquement si vous uploadez une image ci-dessus.')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Indexation & Vérification moteurs')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('seo_google_verification')
                                            ->label('Code Google Search Console')
                                            ->placeholder('ex. abcdef123456...')
                                            ->helperText('Valeur de l’attribut content de la balise google-site-verification.'),

                                        TextInput::make('seo_bing_verification')
                                            ->label('Code Bing Webmaster Tools')
                                            ->placeholder('ex. 123456ABCDEF...'),

                                        TextInput::make('seo_robots_default')
                                            ->label('Directive meta robots par défaut')
                                            ->helperText('Recommandé Google : index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 4 : DONNÉES STRUCTURÉES (SCHEMA.ORG)
                         * ===================================================== */
                        Tab::make('Schema.org (JSON-LD)')
                            ->icon(Heroicon::OutlinedCodeBracket)
                            ->schema([
                                Section::make('Identité & Autorité (Person + ProfessionalService)')
                                    ->description('Les réseaux sociaux configurés dans « Paramètres du site » sont automatiquement injectés dans sameAs.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('seo_schema_job_title')
                                            ->label('Fonction / Titre (jobTitle)')
                                            ->columnSpanFull(),

                                        TextInput::make('seo_schema_area_served')
                                            ->label('Zones servies (séparées par des virgules)'),

                                        TextInput::make('seo_schema_knows_about')
                                            ->label('Domaines d’expertise (knowsAbout, séparés par des virgules)'),
                                    ]),

                                Section::make('Prévisualisation du @graph JSON-LD global')
                                    ->schema([
                                        Placeholder::make('json_ld_preview')
                                            ->hiddenLabel()
                                            ->content(function (): HtmlString {
                                                $json = json_encode(
                                                    app(SeoService::class)->globalJsonLd(),
                                                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                                                );

                                                return new HtmlString(
                                                    '<pre class="rounded-xl bg-gray-950 text-gray-100 p-4 text-xs overflow-x-auto leading-relaxed">'.e((string) $json).'</pre>'
                                                );
                                            }),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 5 : CRAWL, SITEMAP & BOTS IA
                         * ===================================================== */
                        Tab::make('Crawl & Bots IA')
                            ->icon(Heroicon::OutlinedCpuChip)
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Section::make('Paramètres robots.txt & /llms.txt')
                                            ->schema([
                                                Toggle::make('seo_allow_ai_crawlers')
                                                    ->label('Autoriser les crawlers IA (GPTBot, ClaudeBot, PerplexityBot, Google-Extended)')
                                                    ->helperText('Recommandé si vous souhaitez être cité dans les réponses IA (ChatGPT Search, Perplexity, AI Overviews).')
                                                    ->live(),

                                                Toggle::make('seo_enable_llms_txt')
                                                    ->label('Activer le fichier /llms.txt')
                                                    ->helperText('Expose un résumé Markdown structuré de vos meilleures pages et contenus.'),

                                                Textarea::make('seo_robots_extra')
                                                    ->label('Directives robots.txt personnalisées (optionnel)')
                                                    ->rows(4)
                                                    ->placeholder("# Exemple :\n# User-agent: AhrefsBot\n# Disallow: /"),
                                            ]),

                                        Section::make('Aperçu du /robots.txt généré')
                                            ->schema([
                                                Placeholder::make('robots_preview')
                                                    ->hiddenLabel()
                                                    ->content(fn (): HtmlString => new HtmlString(
                                                        '<pre class="rounded-xl bg-gray-950 text-gray-100 p-4 text-xs overflow-x-auto leading-relaxed">'.e(app(SeoService::class)->robotsTxt()).'</pre>'
                                                    )),
                                            ]),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Enregistrer')
                ->icon(Heroicon::OutlinedCheck)
                ->action('save'),

            Action::make('sitemap')
                ->label('Sitemap XML')
                ->icon(Heroicon::OutlinedMap)
                ->color('gray')
                ->url(route('seo.sitemap'), shouldOpenInNewTab: true),

            Action::make('robots')
                ->label('robots.txt')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->url(route('seo.robots'), shouldOpenInNewTab: true),

            Action::make('llms')
                ->label('llms.txt')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('gray')
                ->url(route('seo.llms'), shouldOpenInNewTab: true),

            Action::make('clearSeoCache')
                ->label('Vider le cache SEO')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->action('clearSeoCache'),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        if (! empty($state['seo_og_image_upload'])) {
            $state['seo_default_og_image'] = $state['seo_og_image_upload'];
        }
        unset($state['seo_og_image_upload']);

        SiteSetting::setMany($state, 'seo');
        Cache::forget('zayn_seo_sitemap_xml');

        Notification::make()
            ->title('Configuration SEO enregistrée')
            ->body('Les balises, le sitemap et robots.txt sont mis à jour.')
            ->success()
            ->send();
    }

    public function clearSeoCache(): void
    {
        Cache::forget(SiteSetting::CACHE_KEY);
        Cache::forget(Redirect::CACHE_KEY);
        Cache::forget('zayn_seo_sitemap_xml');

        Notification::make()
            ->title('Cache SEO vidé')
            ->body('Le sitemap XML, les redirections et les paramètres seront régénérés à la prochaine requête.')
            ->success()
            ->send();
    }
}
