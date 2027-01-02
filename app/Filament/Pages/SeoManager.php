<?php

namespace App\Filament\Pages;

use App\Filament\Support\MediaPickerAction;
use App\Models\Redirect;
use App\Models\SiteSetting;
use App\Services\CacheMaintenanceService;
use App\Services\SeoService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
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
            'seo_meta_verification' => $settings['seo_meta_verification'],
            'seo_robots_default' => $settings['seo_robots_default'],

            'seo_schema_job_title' => $settings['seo_schema_job_title'],
            'seo_schema_area_served' => $settings['seo_schema_area_served'],
            'seo_schema_knows_about' => $settings['seo_schema_knows_about'],

            'seo_allow_ai_crawlers' => filter_var($settings['seo_allow_ai_crawlers'], FILTER_VALIDATE_BOOLEAN),
            'seo_enable_llms_txt' => filter_var($settings['seo_enable_llms_txt'], FILTER_VALIDATE_BOOLEAN),
            'seo_robots_extra' => $settings['seo_robots_extra'],

            'seo_index_home' => filter_var($settings['seo_index_home'], FILTER_VALIDATE_BOOLEAN),
            'seo_index_services' => filter_var($settings['seo_index_services'], FILTER_VALIDATE_BOOLEAN),
            'seo_index_case_studies' => filter_var($settings['seo_index_case_studies'], FILTER_VALIDATE_BOOLEAN),
            'seo_index_courses' => filter_var($settings['seo_index_courses'], FILTER_VALIDATE_BOOLEAN),
            'seo_index_blog' => filter_var($settings['seo_index_blog'], FILTER_VALIDATE_BOOLEAN),
            'seo_index_about' => filter_var($settings['seo_index_about'], FILTER_VALIDATE_BOOLEAN),
            'seo_index_contact' => filter_var($settings['seo_index_contact'], FILTER_VALIDATE_BOOLEAN),
            'seo_index_posts' => filter_var($settings['seo_index_posts'], FILTER_VALIDATE_BOOLEAN),
            'seo_index_case_study_items' => filter_var($settings['seo_index_case_study_items'], FILTER_VALIDATE_BOOLEAN),
            'seo_index_course_items' => filter_var($settings['seo_index_course_items'], FILTER_VALIDATE_BOOLEAN),
            'seo_noindex_filtered_queries' => filter_var($settings['seo_noindex_filtered_queries'], FILTER_VALIDATE_BOOLEAN),
            'seo_auto_redirect_slug_change' => filter_var($settings['seo_auto_redirect_slug_change'], FILTER_VALIDATE_BOOLEAN),
            'seo_auto_redirect_parent' => filter_var($settings['seo_auto_redirect_parent'], FILTER_VALIDATE_BOOLEAN),
            'seo_auto_redirect_parent_code' => (string) ($settings['seo_auto_redirect_parent_code'] ?: '301'),
            'seo_404_fallback_home' => filter_var($settings['seo_404_fallback_home'], FILTER_VALIDATE_BOOLEAN),
            'seo_enable_404_monitor' => filter_var($settings['seo_enable_404_monitor'], FILTER_VALIDATE_BOOLEAN),
            'seo_indexnow_key' => $settings['seo_indexnow_key'],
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
                                        $score = (int) $report['score'];
                                        $tone = match (true) {
                                            $score >= 90 => 'is-emerald',
                                            $score >= 75 => 'is-blue',
                                            $score >= 55 => 'is-amber',
                                            default => 'is-rose',
                                        };

                                        $checksHtml = collect($report['checks'])->map(function (array $check): string {
                                            $icon = $check['ok']
                                                ? '<span class="zseo-icon zseo-icon-ok">✓</span>'
                                                : '<span class="zseo-icon zseo-icon-warn">!</span>';

                                            return '<div class="zseo-check-item">'
                                                .$icon
                                                .'<div class="zseo-check-body">'
                                                .'<p class="zseo-check-title">'.e($check['label']).'</p>'
                                                .'<p class="zseo-check-detail">'.e($check['detail']).'</p>'
                                                .'</div>'
                                                .'</div>';
                                        })->implode('');

                                        $issues = collect($report['issues']);
                                        $errorCount = $issues->where('severity', 'error')->count();
                                        $warningCount = $issues->where('severity', 'warning')->count();
                                        $infoCount = $issues->whereNotIn('severity', ['error', 'warning'])->count();

                                        $summaryPills = '';
                                        if ($errorCount > 0) {
                                            $summaryPills .= '<span class="zseo-pill is-error">'.$errorCount.' critique'.($errorCount > 1 ? 's' : '').'</span>';
                                        }
                                        if ($warningCount > 0) {
                                            $summaryPills .= '<span class="zseo-pill is-warning">'.$warningCount.' attention</span>';
                                        }
                                        if ($infoCount > 0) {
                                            $summaryPills .= '<span class="zseo-pill is-info">'.$infoCount.' conseil'.($infoCount > 1 ? 's' : '').'</span>';
                                        }

                                        if ($issues->isEmpty()) {
                                            $issuesHtml = '<div class="zseo-empty-ok">Aucune alerte détectée. Votre socle SEO technique et éditorial est propre.</div>';
                                        } else {
                                            $categories = $issues->groupBy('category')->map->count()->sortDesc();
                                            $filterBar = '<div class="zseo-filter-bar">'
                                                .'<button type="button" class="zseo-filter-pill" :class="cat === \'all\' ? \'is-active\' : \'\'" @click="cat = \'all\'">Tout ('.$issues->count().')</button>';
                                            foreach ($categories as $catName => $catCount) {
                                                $catJs = e((string) json_encode((string) $catName, JSON_UNESCAPED_UNICODE));
                                                $filterBar .= '<button type="button" class="zseo-filter-pill" :class="cat === '.$catJs.' ? \'is-active\' : \'\'" @click="cat = '.$catJs.'">'.e((string) $catName).' ('.$catCount.')</button>';
                                            }
                                            $filterBar .= '</div>';

                                            $rows = $issues->map(function (array $issue): string {
                                                $sevTone = match ($issue['severity']) {
                                                    'error' => 'is-error',
                                                    'warning' => 'is-warning',
                                                    default => 'is-info',
                                                };
                                                $sevLabel = match ($issue['severity']) {
                                                    'error' => 'Critique',
                                                    'warning' => 'Attention',
                                                    default => 'Conseil',
                                                };
                                                $catJs = e((string) json_encode((string) $issue['category'], JSON_UNESCAPED_UNICODE));
                                                $actionLink = $issue['edit_url']
                                                    ? '<a href="'.e($issue['edit_url']).'" class="zseo-action-btn">Corriger</a>'
                                                    : '';

                                                return '<div class="zseo-issue-row" x-show="cat === \'all\' || cat === '.$catJs.'" x-transition.opacity.duration.150ms>'
                                                    .'<div class="zseo-issue-main">'
                                                    .'<div class="zseo-issue-meta">'
                                                    .'<span class="zseo-pill '.$sevTone.'">'.$sevLabel.'</span>'
                                                    .'<span class="zseo-cat-chip">'.e($issue['category']).'</span>'
                                                    .'</div>'
                                                    .'<p class="zseo-issue-title">'.e($issue['title']).'</p>'
                                                    .'<p class="zseo-issue-detail">'.e($issue['detail']).'</p>'
                                                    .'</div>'
                                                    .$actionLink
                                                    .'</div>';
                                            })->implode('');

                                            $issuesHtml = '<div x-data="{ cat: \'all\' }">'.$filterBar.'<div class="zseo-issues-scroll">'.$rows.'</div></div>';
                                        }

                                        return new HtmlString(
                                            '<div class="zseo-stack">'
                                            .'<div class="zseo-kpi-grid">'
                                            .'<div class="zseo-card">'
                                            .'<p class="zseo-kpi-label">Score santé SEO</p>'
                                            .'<div class="zseo-kpi-row"><span class="zseo-kpi-value '.$tone.'">'.$score.'/100</span><span class="zseo-pill '.$tone.'">'.e($report['grade']).'</span></div>'
                                            .'<div class="zseo-progress"><div class="zseo-progress-bar '.$tone.'" style="width: '.min(100, max(0, $score)).'%;"></div></div>'
                                            .'</div>'
                                            .'<div class="zseo-card">'
                                            .'<p class="zseo-kpi-label">URLs dans le Sitemap</p>'
                                            .'<div class="zseo-kpi-row"><span class="zseo-kpi-value">'.$report['indexable_urls_count'].'</span></div>'
                                            .'<p class="zseo-kpi-sub">Pages &amp; contenus indexables</p>'
                                            .'</div>'
                                            .'<div class="zseo-card">'
                                            .'<p class="zseo-kpi-label">Redirections actives</p>'
                                            .'<div class="zseo-kpi-row"><span class="zseo-kpi-value">'.$report['active_redirects_count'].'</span></div>'
                                            .'<p class="zseo-kpi-sub">Règles 301 / 302 / 410 en vigueur</p>'
                                            .'</div>'
                                            .'<div class="zseo-card">'
                                            .'<p class="zseo-kpi-label">Contenus en noindex</p>'
                                            .'<div class="zseo-kpi-row"><span class="zseo-kpi-value">'.$report['noindex_count'].'</span></div>'
                                            .'<p class="zseo-kpi-sub">Exclus volontairement de Google</p>'
                                            .'</div>'
                                            .'</div>'
                                            .'<div class="zseo-split">'
                                            .'<div class="zseo-card">'
                                            .'<div class="zseo-card-header"><h3 class="zseo-card-title">Contrôles techniques globaux</h3></div>'
                                            .'<div class="zseo-check-list">'.$checksHtml.'</div>'
                                            .'</div>'
                                            .'<div class="zseo-card">'
                                            .'<div class="zseo-card-header"><h3 class="zseo-card-title">Alertes &amp; optimisations ('.$issues->count().')</h3><div class="zseo-summary-pills">'.$summaryPills.'</div></div>'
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
                                                    '<div class="zseo-serp-card">'
                                                    .'<div class="zseo-serp-url">'.$url.'</div>'
                                                    .'<div class="zseo-serp-title">'.Str::limit($title, 65).'</div>'
                                                    .'<div class="zseo-serp-desc">'.Str::limit($desc, 165).'</div>'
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
                                                    '<div class="zseo-og-card">'
                                                    .'<img src="'.e((string) $current).'" alt="Aperçu OG" class="zseo-og-img">'
                                                    .'<div class="zseo-og-caption">'.e((string) $current).'</div>'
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
                                            ->live(onBlur: true)
                                            ->hintAction(MediaPickerAction::forPathInput('seo_default_og_image', includeSvg: false, clearField: 'seo_og_image_upload'))
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Indexation & Vérification moteurs')
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('seo_google_verification')
                                            ->label('Code Google Search Console')
                                            ->placeholder('ex. abcdef123456...')
                                            ->helperText('Valeur de l’attribut content de la balise google-site-verification.'),

                                        TextInput::make('seo_bing_verification')
                                            ->label('Code Bing Webmaster Tools')
                                            ->placeholder('ex. 123456ABCDEF...'),

                                        TextInput::make('seo_meta_verification')
                                            ->label('Code Meta Domain Verification')
                                            ->placeholder('ex. 9x8y7z6w5v4u3t...')
                                            ->helperText('Valeur content de facebook-domain-verification (Business Manager).'),

                                        TextInput::make('seo_robots_default')
                                            ->label('Directive meta robots par défaut')
                                            ->helperText('Recommandé Google : index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 4 : CONTRÔLE D'INDEXATION & 301 (RANK MATH STYLE)
                         * ===================================================== */
                        Tab::make('Indexation & 301')
                            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                            ->schema([
                                Section::make('Indexation des pages principales')
                                    ->description('Désactiver une page la passe automatiquement en « noindex, follow » et la retire du sitemap XML.')
                                    ->columns(3)
                                    ->schema([
                                        Toggle::make('seo_index_home')->label('Accueil (/)'),
                                        Toggle::make('seo_index_services')->label('Services (/services)'),
                                        Toggle::make('seo_index_case_studies')->label('Archive études de cas'),
                                        Toggle::make('seo_index_courses')->label('Catalogue formations'),
                                        Toggle::make('seo_index_blog')->label('Archive blog (/blog)'),
                                        Toggle::make('seo_index_about')->label('À propos (/a-propos)'),
                                        Toggle::make('seo_index_contact')->label('Contact (/contact)'),
                                    ]),

                                Section::make('Indexation par type de contenu & filtres')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('seo_index_posts')->label('Articles de blog (/blog/*)'),
                                        Toggle::make('seo_index_case_study_items')->label('Fiches études de cas (/etudes-de-cas/*)'),
                                        Toggle::make('seo_index_course_items')->label('Fiches formations (/formations/*)'),
                                        Toggle::make('seo_noindex_filtered_queries')
                                            ->label('Mettre en « noindex, follow » les URLs filtrées / paginées')
                                            ->helperText('Évite le contenu dupliqué sur ?categorie=, ?recherche=, ?page=, ?tag=, etc.'),
                                    ]),

                                Section::make('Redirections automatiques 301 & Moniteur 404')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('seo_auto_redirect_slug_change')
                                            ->label('301 automatique si le slug d’un article, d’une étude ou d’une formation change')
                                            ->helperText('Évite toute erreur 404 et aplatit les chaînes de redirections.'),

                                        Toggle::make('seo_enable_404_monitor')
                                            ->label('Activer le Moniteur 404')
                                            ->helperText('Journalise les URLs introuvables dans SEO → Moniteur 404.'),

                                        Toggle::make('seo_auto_redirect_parent')
                                            ->label('Rediriger automatiquement une URL 404 vers son parent logique')
                                            ->helperText('Ex. /blog/ancien-article → /blog, /etudes-de-cas/ancien-projet → /etudes-de-cas.'),

                                        Select::make('seo_auto_redirect_parent_code')
                                            ->label('Code HTTP pour la redirection vers le parent')
                                            ->options([
                                                '301' => '301 Permanente (recommandé)',
                                                '302' => '302 Temporaire',
                                            ])
                                            ->required(),

                                        Toggle::make('seo_404_fallback_home')
                                            ->label('Rediriger aussi les autres 404 racine vers l’accueil (/)')
                                            ->helperText('Désactivé par défaut (préférable pour éviter les « soft 404 » dans Google Search Console).')
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        /* =====================================================
                         * TAB 5 : DONNÉES STRUCTURÉES (SCHEMA.ORG)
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
                                                    '<pre class="zseo-code-block">'.e((string) $json).'</pre>'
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
                                                        '<pre class="zseo-code-block">'.e(app(SeoService::class)->robotsTxt()).'</pre>'
                                                    )),
                                            ]),
                                    ]),

                                Section::make('IndexNow (indexation instantanée Bing, Yandex, DuckDuckGo)')
                                    ->description('Expose automatiquement /indexnow-{cle}.txt et notifie les moteurs à la demande.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('seo_indexnow_key')
                                            ->label('Clé IndexNow')
                                            ->placeholder('ex. 9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c')
                                            ->helperText('8 à 128 caractères alphanumériques ou tirets. Utilisez le bouton « Générer clé IndexNow » ou saisissez la vôtre.')
                                            ->regex('/^[A-Za-z0-9\-]{8,128}$/')
                                            ->columnSpanFull(),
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

            ActionGroup::make([
                Action::make('sitemap')
                    ->label('Ouvrir Sitemap XML')
                    ->icon(Heroicon::OutlinedMap)
                    ->url(route('seo.sitemap'), shouldOpenInNewTab: true),

                Action::make('robots')
                    ->label('Ouvrir robots.txt')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(route('seo.robots'), shouldOpenInNewTab: true),

                Action::make('llms')
                    ->label('Ouvrir llms.txt')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->url(route('seo.llms'), shouldOpenInNewTab: true),

                Action::make('indexNowPing')
                    ->label('Ping IndexNow')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->action('pingIndexNow'),

                Action::make('generateIndexNowKey')
                    ->label('Générer clé IndexNow')
                    ->icon(Heroicon::OutlinedKey)
                    ->action('generateIndexNowKey'),
            ])
                ->label('Fichiers & IndexNow')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('gray')
                ->button(),

            ActionGroup::make([
                Action::make('clearSeoCache')
                    ->label('Vider le cache SEO')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->action('clearSeoCache'),

                Action::make('clearAllCache')
                    ->label('Purger SEO + maintenance')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action('clearAllCache'),
            ])
                ->label('Cache')
                ->icon(Heroicon::OutlinedBolt)
                ->color('warning')
                ->button(),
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

    public function generateIndexNowKey(): void
    {
        $key = Str::lower(Str::random(32));
        SiteSetting::setMany(['seo_indexnow_key' => $key], 'seo');
        $this->data['seo_indexnow_key'] = $key;

        Notification::make()
            ->title('Clé IndexNow générée')
            ->body("Fichier actif : /indexnow-{$key}.txt")
            ->success()
            ->send();
    }

    public function pingIndexNow(): void
    {
        $result = app(SeoService::class)->submitIndexNow();

        Notification::make()
            ->title($result['ok'] ? 'IndexNow notifié' : 'Envoi IndexNow impossible')
            ->body($result['message'])
            ->{$result['ok'] ? 'success' : 'warning'}()
            ->send();
    }

    public function clearSeoCache(): void
    {
        app(CacheMaintenanceService::class)->clearSeoCache();

        Notification::make()
            ->title('Cache SEO vidé')
            ->body('Le sitemap XML, les redirections et les paramètres seront régénérés à la prochaine requête.')
            ->success()
            ->send();
    }

    public function clearAllCache(): void
    {
        app(CacheMaintenanceService::class)->clearAll();

        Notification::make()
            ->title('Tous les caches ont été purgés')
            ->body('Cache applicatif, SEO, vues Blade, config et routes ont été effacés.')
            ->success()
            ->send();
    }
}
