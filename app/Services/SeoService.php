<?php

namespace App\Services;

use App\Models\CaseStudy;
use App\Models\Course;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SeoService
{
    /**
     * @var array<string, array{width?: int, height?: int}>
     */
    protected static array $dimensionCache = [];

    public function baseUrl(): string
    {
        $configured = trim((string) SiteSetting::get('seo_site_url', ''));
        if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL)) {
            return rtrim($configured, '/');
        }

        return rtrim(url('/'), '/');
    }

    public function preferredSourceHost(): string
    {
        $host = strtolower((string) parse_url($this->baseUrl(), PHP_URL_HOST));
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local')) {
            return 'zaynlondji.com';
        }

        return preg_replace('/^www\./', '', $host) ?: 'zaynlondji.com';
    }

    public function absoluteUrl(?string $pathOrUrl): ?string
    {
        $value = trim((string) $pathOrUrl);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $value) === 1) {
            return $value;
        }

        return $this->baseUrl().'/'.ltrim($value, '/');
    }

    public function resolveImageUrl(?string $pathOrUrl): ?string
    {
        $value = trim((string) $pathOrUrl);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $value) === 1) {
            return $value;
        }

        if (str_starts_with($value, '/')) {
            return $this->baseUrl().$value;
        }

        if (str_starts_with($value, 'images/') || str_starts_with($value, 'storage/')) {
            return $this->baseUrl().'/'.$value;
        }

        return $this->baseUrl().'/storage/'.ltrim($value, '/');
    }

    public function canonicalUrl(?string $override = null, ?Request $request = null): string
    {
        $overrideTrimmed = trim((string) $override);
        if ($overrideTrimmed !== '' && filter_var($overrideTrimmed, FILTER_VALIDATE_URL)) {
            return $overrideTrimmed;
        }

        $request = $request ?? request();
        $path = '/'.ltrim($request->path(), '/');
        if ($path === '//' || $path === '/.') {
            $path = '/';
        }

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $this->baseUrl().$path;
    }

    public function fitTitle(string $base, string $longSuffix = ' — Zayn LONDJI', string $shortSuffix = ' | Zayn LONDJI', int $max = 60): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', strip_tags($base)) ?? '');
        if ($clean === '') {
            return 'Zayn LONDJI';
        }

        if (mb_strlen($clean.$longSuffix) <= $max) {
            return $clean.$longSuffix;
        }

        if (mb_strlen($clean.$shortSuffix) <= $max) {
            return $clean.$shortSuffix;
        }

        if (mb_strlen($clean) <= $max) {
            return $clean;
        }

        return rtrim(Str::limit($clean, $max, ''), " .,;:-–—");
    }

    public function fitDescription(string $primary, string $fallback = '', int $min = 115, int $max = 158): string
    {
        $clean = static fn (string $text): string => trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
        // Strip basic markdown markers when falling back to article bodies.
        $cleanFallback = $clean(preg_replace('/[#*_`>\[\]()]+/u', ' ', $fallback) ?? '');
        $first = $clean($primary);

        $candidate = $first;
        if (mb_strlen($candidate) < $min && $cleanFallback !== '') {
            if ($candidate === '') {
                $candidate = $cleanFallback;
            } elseif (! str_contains(mb_strtolower($cleanFallback), mb_strtolower($candidate))) {
                $candidate = rtrim($candidate, '. ').'. '.$cleanFallback;
            } else {
                $candidate = $cleanFallback;
            }
        }

        if (mb_strlen($candidate) <= $max) {
            return $candidate;
        }

        $truncated = mb_substr($candidate, 0, $max);
        $lastSpace = mb_strrpos($truncated, ' ');
        if ($lastSpace !== false && $lastSpace >= (int) ($max * 0.65)) {
            $truncated = mb_substr($truncated, 0, $lastSpace);
        }

        return rtrim($truncated, " .,;:-–—").'…';
    }

    public function isRouteIndexable(?string $routeName): bool
    {
        $map = [
            'home' => 'seo_index_home',
            'services' => 'seo_index_services',
            'case-studies.index' => 'seo_index_case_studies',
            'case-studies.show' => 'seo_index_case_study_items',
            'courses.index' => 'seo_index_courses',
            'courses.show' => 'seo_index_course_items',
            'blog.index' => 'seo_index_blog',
            'blog.show' => 'seo_index_posts',
            'about' => 'seo_index_about',
            'contact' => 'seo_index_contact',
        ];

        $settingKey = $routeName !== null ? ($map[$routeName] ?? null) : null;
        if ($settingKey === null) {
            return true;
        }

        return SiteSetting::bool($settingKey, true);
    }

    public function robotsDirectiveFor(Request $request, ?string $explicit = null): string
    {
        $explicitTrimmed = trim((string) ($explicit ?? ''));
        if ($explicitTrimmed !== '') {
            return $explicitTrimmed;
        }

        if (! $this->isRouteIndexable($request->route()?->getName())) {
            return 'noindex, follow';
        }

        if (SiteSetting::bool('seo_noindex_filtered_queries', true)) {
            $filterKeys = ['categorie', 'category', 'recherche', 'search', 'q', 'tag', 'page', 'sort', 'niveau', 'level'];
            foreach ($filterKeys as $key) {
                $val = $request->query($key);
                if (is_string($val) && trim($val) !== '') {
                    return 'noindex, follow';
                }
                if (is_numeric($val)) {
                    return 'noindex, follow';
                }
            }
        }

        return (string) SiteSetting::get('seo_robots_default', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1');
    }

    public function logicalParentPath(string $normalizedPath): ?string
    {
        $path = Redirect::normalizePath($normalizedPath);

        if (str_starts_with($path, '/blog/') && $path !== '/blog') {
            return '/blog';
        }
        if (str_starts_with($path, '/etudes-de-cas/') && $path !== '/etudes-de-cas') {
            return '/etudes-de-cas';
        }
        if (str_starts_with($path, '/formations/') && $path !== '/formations') {
            return '/formations';
        }
        if (str_starts_with($path, '/services/') && $path !== '/services') {
            return '/services';
        }

        if (SiteSetting::bool('seo_404_fallback_home', false) && $path !== '/') {
            return '/';
        }

        return null;
    }

    public function hasUnpublishedMatchingSlug(string $normalizedPath): bool
    {
        $path = Redirect::normalizePath($normalizedPath);

        if (str_starts_with($path, '/blog/') && Schema::hasTable('posts')) {
            $slug = Str::after($path, '/blog/');

            return $slug !== '' && ! str_contains($slug, '/') && Post::query()->where('slug', $slug)->exists();
        }

        if (str_starts_with($path, '/etudes-de-cas/') && Schema::hasTable('case_studies')) {
            $slug = Str::after($path, '/etudes-de-cas/');

            return $slug !== '' && ! str_contains($slug, '/') && CaseStudy::query()->where('slug', $slug)->exists();
        }

        if (str_starts_with($path, '/formations/') && Schema::hasTable('courses')) {
            $slug = Str::after($path, '/formations/');

            return $slug !== '' && ! str_contains($slug, '/') && Course::query()->where('slug', $slug)->exists();
        }

        return false;
    }

    /**
     * @param  array<int, string>  $urls
     * @return array{ok: bool, status: int, message: string, submitted: int}
     */
    public function submitIndexNow(array $urls = []): array
    {
        $key = trim((string) SiteSetting::get('seo_indexnow_key', ''));
        if ($key === '') {
            return [
                'ok' => false,
                'status' => 0,
                'message' => 'Générez ou renseignez d’abord une clé IndexNow.',
                'submitted' => 0,
            ];
        }

        $urlList = $urls !== []
            ? array_values(array_unique(array_filter($urls)))
            : array_values(array_unique(array_column($this->sitemapEntries(), 'loc')));

        if ($urlList === []) {
            return [
                'ok' => false,
                'status' => 0,
                'message' => 'Aucune URL indexable à soumettre.',
                'submitted' => 0,
            ];
        }

        $baseUrl = $this->baseUrl();
        $host = (string) parse_url($baseUrl, PHP_URL_HOST);

        $response = Http::timeout(8)
            ->acceptJson()
            ->post('https://api.indexnow.org/indexnow', [
                'host' => $host,
                'key' => $key,
                'keyLocation' => "{$baseUrl}/indexnow-{$key}.txt",
                'urlList' => array_slice($urlList, 0, 10000),
            ]);

        $ok = in_array($response->status(), [200, 202], true);

        return [
            'ok' => $ok,
            'status' => $response->status(),
            'message' => $ok
                ? count($urlList).' URL(s) soumise(s) à IndexNow (Bing, Yandex, DuckDuckGo…).'
                : 'Réponse HTTP '.$response->status().' reçue d’IndexNow.',
            'submitted' => $ok ? count($urlList) : 0,
        ];
    }

    public function defaultOgImageUrl(): string
    {
        $configured = (string) SiteSetting::get('seo_default_og_image', '/images/brand/og-default.png');

        return $this->resolveImageUrl($configured) ?? ($this->baseUrl().'/images/brand/og-default.png');
    }

    /**
     * @return array{width?: int, height?: int}
     */
    public function imageDimensions(?string $relativeOrAbsolutePath): array
    {
        $value = trim((string) $relativeOrAbsolutePath);
        if ($value === '') {
            return [];
        }

        if (array_key_exists($value, self::$dimensionCache)) {
            return self::$dimensionCache[$value];
        }

        $localPath = null;
        $pathPart = preg_match('/^https?:\/\//i', $value) === 1
            ? (string) (parse_url($value, PHP_URL_PATH) ?? '')
            : $value;

        $normalized = ltrim($pathPart, '/');
        if ($normalized === '') {
            return self::$dimensionCache[$value] = [];
        }

        if (str_starts_with($normalized, 'storage/')) {
            $candidate = storage_path('app/public/'.Str::after($normalized, 'storage/'));
            if (is_file($candidate)) {
                $localPath = $candidate;
            }
        } else {
            $candidate = public_path($normalized);
            if (is_file($candidate)) {
                $localPath = $candidate;
            } else {
                $storageCandidate = storage_path('app/public/'.$normalized);
                if (is_file($storageCandidate)) {
                    $localPath = $storageCandidate;
                }
            }
        }

        if ($localPath === null) {
            return self::$dimensionCache[$value] = [];
        }

        $info = @getimagesize($localPath);
        if (! is_array($info) || ($info[0] ?? 0) <= 0 || ($info[1] ?? 0) <= 0) {
            return self::$dimensionCache[$value] = [];
        }

        return self::$dimensionCache[$value] = [
            'width' => (int) $info[0],
            'height' => (int) $info[1],
        ];
    }

    /**
     * @return array<string, array<int, array{q: string, a: string}>>
     */
    public static function homeFaqs(): array
    {
        return [
            'general' => [
                ['q' => 'Qui peut faire appel à vous ?', 'a' => 'J’accompagne des dirigeants, PME, cabinets spécialisés et groupes multi-filiales qui veulent générer des demandes qualifiées, professionnaliser leur présence web ou structurer leurs outils internes.'],
                ['q' => 'Faut-il déjà avoir un site web ?', 'a' => 'Non. Nous pouvons créer votre premier site orienté conversion, refondre un site existant (WordPress, Drupal ou sur mesure) ou démarrer directement par vos priorités : référencement Google, campagnes publicitaires ou outil métier.'],
                ['q' => 'Dans quelles zones intervenez-vous ?', 'a' => 'J’interviens au Cameroun, en Afrique francophone et en Europe, avec des missions déjà menées localement et à distance.'],
                ['q' => 'Avec qui vais-je échanger pendant le projet ?', 'a' => 'Vous échangez directement avec moi du diagnostic à la livraison. Je reste votre interlocuteur unique et coordonne les ressources nécessaires selon le périmètre.'],
            ],
            'accompagnement' => [
                ['q' => 'Dois-je prendre tous vos services ?', 'a' => 'Non. Vous pouvez activer un levier précis (audit, SEO, campagnes Google Ads / Meta Ads, site web, ERP ou automatisation) ou les combiner dans un accompagnement global.'],
                ['q' => 'Comment sont gérées les campagnes Google Ads et Meta Ads ?', 'a' => 'Les campagnes tournent directement sur vos propres comptes publicitaires, avec un budget 100 % transparent, un tracking des conversions fiable et des points réguliers sur le coût par lead.'],
                ['q' => 'Pouvez-vous reprendre un site WordPress ou Drupal déjà en place ?', 'a' => 'Oui. Nous auditons l’existant (structure, vitesse, SEO, sécurité, formulaires et connexions CRM) avant de décider ce qu’il faut optimiser, refondre ou reconnecter.'],
                ['q' => 'Recevrai-je une proposition détaillée avant le démarrage ?', 'a' => 'Oui. Après l’échange découverte de 30 minutes, je vous remets une proposition claire précisant objectifs, livrables, calendrier et budget. Rien ne démarre sans votre validation.'],
                ['q' => 'Resterai-je propriétaire de mes outils et comptes ?', 'a' => 'À 100 %. Votre site web, votre code, vos comptes publicitaires Google Ads / Meta Ads et vos données vous appartiennent intégralement.'],
            ],
            'automatisation' => [
                ['q' => 'Quels exemples concrets peut-on automatiser ?', 'a' => 'Connexion entre votre site web et votre CRM (type Zoho CRM), qualification automatique des leads, relances commerciales, alertes WhatsApp, préparation de rapports ou centralisation des données.'],
                ['q' => 'Quand faut-il passer d’Excel à un ERP/CRM métier léger ?', 'a' => 'Dès que vos équipes perdent du temps à recopier des informations entre fichiers, notes et conversations pour suivre clients, chantiers, encaissements, dépenses ou avances.'],
                ['q' => 'Faut-il obligatoirement utiliser l’intelligence artificielle ?', 'a' => 'Non. L’IA est déployée uniquement lorsqu’elle apporte un gain concret et fiable. De nombreux flux fonctionnent très bien avec des automatisations classiques (n8n, Make, APIs).'],
                ['q' => 'Mon équipe saura-t-elle utiliser les outils livrés ?', 'a' => 'Oui. La prise en main fait partie de la mission : formation des utilisateurs, repères opérationnels et documentation claire.'],
            ],
            'formations' => [
                ['q' => 'Quels sujets sont abordés dans les formations ?', 'a' => 'Les programmes couvrent le référencement Google (SEO & Google Business Profile), les campagnes publicitaires et les automatisations avec l’IA.'],
                ['q' => 'Faut-il déjà avoir des connaissances techniques ?', 'a' => 'Cela dépend du module. Chaque page formation indique précisément le niveau requis et les prérequis. Vous pouvez aussi me contacter avant de choisir.'],
                ['q' => 'Proposez-vous des ateliers privés pour les entreprises ?', 'a' => 'Oui. J’interviens sur mesure pour former vos équipes à vos propres outils (SEO, WordPress, campagnes publicitaires ou workflows IA).'],
                ['q' => 'Puis-je suivre une formation à mon rythme ?', 'a' => 'Oui. Les contenus sont structurés en modules accessibles depuis votre espace membre, à votre rythme.'],
            ],
        ];
    }

    public function globalJsonLd(): array
    {
        $site = SiteSetting::allKeyed();
        $baseUrl = $this->baseUrl();
        $siteName = $site['site_name'] ?: 'Zayn LONDJI';
        $contactEmail = $site['contact_email'] ?: 'hello@zaynlondji.com';

        $sameAs = array_values(array_filter([
            $site['social_linkedin'] ?? null,
            $site['social_github'] ?? null,
            $site['social_instagram'] ?? null,
            $site['social_youtube'] ?? null,
            $site['social_facebook'] ?? null,
            $site['social_x'] ?? null,
        ], fn ($url) => filled($url) && filter_var($url, FILTER_VALIDATE_URL)));

        $knowsAbout = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) ($site['seo_schema_knows_about'] ?? ''))
        )));

        $areaServed = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) ($site['seo_schema_area_served'] ?? ''))
        )));

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    '@id' => $baseUrl.'/#website',
                    'url' => $baseUrl.'/',
                    'name' => $siteName,
                    'description' => $site['default_meta_description'] ?? '',
                    'inLanguage' => 'fr-FR',
                    'publisher' => ['@id' => $baseUrl.'/#person'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => $baseUrl.'/blog?recherche={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
                array_filter([
                    '@type' => 'Person',
                    '@id' => $baseUrl.'/#person',
                    'name' => $siteName,
                    'url' => $baseUrl.'/a-propos',
                    'image' => SiteSetting::authorAvatarUrl($site),
                    'jobTitle' => $site['seo_schema_job_title'] ?: SiteSetting::authorBio($site),
                    'email' => 'mailto:'.$contactEmail,
                    'sameAs' => $sameAs,
                    'knowsAbout' => $knowsAbout,
                ]),
                array_filter([
                    '@type' => 'ProfessionalService',
                    '@id' => $baseUrl.'/#service',
                    'name' => $siteName,
                    'url' => $baseUrl.'/',
                    'image' => $this->defaultOgImageUrl(),
                    'description' => $site['default_meta_description'] ?? '',
                    'email' => $contactEmail,
                    'founder' => ['@id' => $baseUrl.'/#person'],
                    'areaServed' => $areaServed,
                    'sameAs' => $sameAs,
                ]),
            ],
        ];
    }

    public function homeFaqJsonLd(): array
    {
        $entities = [];
        foreach (self::homeFaqs() as $items) {
            foreach ($items as $item) {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $item['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $item['a'],
                    ],
                ];
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     */
    public function breadcrumbJsonLd(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $index => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    /**
     * @return array<int, array{loc: string, lastmod: ?string, changefreq: string, priority: string, image?: ?string, image_title?: ?string}>
     */
    public function sitemapEntries(): array
    {
        $baseUrl = $this->baseUrl();
        $entries = [];

        $latestCaseUpdate = Schema::hasTable('case_studies')
            ? CaseStudy::published()->max('updated_at')
            : null;
        $latestCourseUpdate = Schema::hasTable('courses')
            ? Course::published()->max('updated_at')
            : null;
        $latestPostUpdate = Schema::hasTable('posts')
            ? Post::published()->max('updated_at')
            : null;

        $formatDate = static fn (mixed $date): ?string => $date ? Carbon::parse($date)->toAtomString() : null;

        $staticPages = [
            ['key' => 'seo_index_home', 'loc' => $baseUrl.'/', 'lastmod' => $formatDate(max([$latestCaseUpdate, $latestCourseUpdate, $latestPostUpdate])), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['key' => 'seo_index_services', 'loc' => $baseUrl.'/services', 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['key' => 'seo_index_case_studies', 'loc' => $baseUrl.'/etudes-de-cas', 'lastmod' => $formatDate($latestCaseUpdate), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['key' => 'seo_index_courses', 'loc' => $baseUrl.'/formations', 'lastmod' => $formatDate($latestCourseUpdate), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['key' => 'seo_index_blog', 'loc' => $baseUrl.'/blog', 'lastmod' => $formatDate($latestPostUpdate), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['key' => 'seo_index_about', 'loc' => $baseUrl.'/a-propos', 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['key' => 'seo_index_contact', 'loc' => $baseUrl.'/contact', 'lastmod' => null, 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['key' => 'seo_index_privacy', 'loc' => $baseUrl.'/politique-de-confidentialite', 'lastmod' => null, 'changefreq' => 'yearly', 'priority' => '0.2'],
            ['key' => 'seo_index_cookies', 'loc' => $baseUrl.'/cookies', 'lastmod' => null, 'changefreq' => 'yearly', 'priority' => '0.2'],
            ['key' => 'seo_index_notices', 'loc' => $baseUrl.'/mentions-legales', 'lastmod' => null, 'changefreq' => 'yearly', 'priority' => '0.2'],
            ['key' => 'seo_index_terms', 'loc' => $baseUrl.'/conditions-utilisation', 'lastmod' => null, 'changefreq' => 'yearly', 'priority' => '0.2'],
        ];

        foreach ($staticPages as $page) {
            $isLegalPage = in_array($page['key'], [
                'seo_index_privacy',
                'seo_index_cookies',
                'seo_index_notices',
                'seo_index_terms',
            ], true);
            if ($isLegalPage && SiteSetting::bool('legal_pages_noindex', true)) {
                continue;
            }
            if (! SiteSetting::bool($page['key'], true)) {
                continue;
            }
            unset($page['key']);
            $entries[] = $page;
        }

        if (Schema::hasTable('case_studies') && SiteSetting::bool('seo_index_case_study_items', true)) {
            CaseStudy::published()
                ->where(fn ($q) => $q->where('robots_noindex', false)->orWhereNull('robots_noindex'))
                ->orderBy('sort_order')
                ->get()
                ->each(function (CaseStudy $caseStudy) use (&$entries, $baseUrl): void {
                    $entries[] = [
                        'loc' => $baseUrl.'/etudes-de-cas/'.$caseStudy->slug,
                        'lastmod' => $caseStudy->updated_at?->toAtomString(),
                        'changefreq' => 'monthly',
                        'priority' => '0.8',
                        'image' => $caseStudy->ogImageUrl(),
                        'image_title' => $caseStudy->title,
                    ];
                });
        }

        if (Schema::hasTable('courses') && SiteSetting::bool('seo_index_course_items', true)) {
            Course::published()
                ->where(fn ($q) => $q->where('robots_noindex', false)->orWhereNull('robots_noindex'))
                ->orderByDesc('id')
                ->get()
                ->each(function (Course $course) use (&$entries, $baseUrl): void {
                    $entries[] = [
                        'loc' => $baseUrl.'/formations/'.$course->slug,
                        'lastmod' => $course->updated_at?->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.8',
                        'image' => $course->ogImageUrl(),
                        'image_title' => $course->title,
                    ];
                });
        }

        if (Schema::hasTable('posts') && SiteSetting::bool('seo_index_posts', true)) {
            Post::published()
                ->where(fn ($q) => $q->where('robots_noindex', false)->orWhereNull('robots_noindex'))
                ->orderByDesc('published_at')
                ->get()
                ->each(function (Post $post) use (&$entries, $baseUrl): void {
                    $entries[] = [
                        'loc' => $baseUrl.'/blog/'.$post->slug,
                        'lastmod' => ($post->updated_at ?? $post->published_at)?->toAtomString(),
                        'changefreq' => 'monthly',
                        'priority' => '0.7',
                        'image' => $post->ogImageUrl(),
                        'image_title' => $post->title,
                    ];
                });
        }

        return $entries;
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function destinationPageOptions(): array
    {
        $options = [
            'Pages principales' => [
                '/' => 'Accueil (/)',
                '/services' => 'Services (/services)',
                '/etudes-de-cas' => 'Études de cas (/etudes-de-cas)',
                '/formations' => 'Formations (/formations)',
                '/blog' => 'Blog (/blog)',
                '/a-propos' => 'À propos (/a-propos)',
                '/contact' => 'Contact (/contact)',
            ],
        ];

        if (Schema::hasTable('case_studies')) {
            $cases = [];
            CaseStudy::published()
                ->orderBy('sort_order')
                ->get(['slug', 'client_name', 'title'])
                ->each(function (CaseStudy $caseStudy) use (&$cases): void {
                    $path = '/etudes-de-cas/'.$caseStudy->slug;
                    $cases[$path] = "{$caseStudy->client_name} — {$caseStudy->title} ({$path})";
                });

            if ($cases !== []) {
                $options['Études de cas'] = $cases;
            }
        }

        if (Schema::hasTable('courses')) {
            $courses = [];
            Course::published()
                ->orderByDesc('id')
                ->get(['slug', 'title'])
                ->each(function (Course $course) use (&$courses): void {
                    $path = '/formations/'.$course->slug;
                    $courses[$path] = "{$course->title} ({$path})";
                });

            if ($courses !== []) {
                $options['Formations'] = $courses;
            }
        }

        if (Schema::hasTable('posts')) {
            $posts = [];
            Post::published()
                ->latest('published_at')
                ->get(['slug', 'title'])
                ->each(function (Post $post) use (&$posts): void {
                    $path = '/blog/'.$post->slug;
                    $posts[$path] = "{$post->title} ({$path})";
                });

            if ($posts !== []) {
                $options['Articles de blog'] = $posts;
            }
        }

        $options['Pages légales'] = [
            '/mentions-legales' => 'Mentions légales (/mentions-legales)',
            '/politique-de-confidentialite' => 'Politique de confidentialité (/politique-de-confidentialite)',
            '/cookies' => 'Politique de cookies (/cookies)',
            '/conditions-utilisation' => 'Conditions d’utilisation (/conditions-utilisation)',
        ];

        return $options;
    }

    public function hasDestinationPageOption(string $path): bool
    {
        $trimmed = trim($path);
        if ($trimmed === '') {
            return false;
        }

        foreach ($this->destinationPageOptions() as $group) {
            if (array_key_exists($trimmed, $group)) {
                return true;
            }
        }

        return false;
    }

    public function robotsTxt(): string
    {
        $baseUrl = $this->baseUrl();
        $allowAi = SiteSetting::bool('seo_allow_ai_crawlers', true);
        $extra = trim((string) SiteSetting::get('seo_robots_extra', ''));

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /mon-espace',
            'Disallow: /proposition',
            'Disallow: /commander',
            'Disallow: /connexion',
            'Disallow: /inscription',
            'Disallow: /deconnexion',
            'Disallow: /verifier-email',
            'Disallow: /mot-de-passe-oublie',
            'Disallow: /reinitialiser-mot-de-passe',
            'Disallow: /auth',
            'Disallow: /livewire',
            'Disallow: /api',
            '',
        ];

        $aiBots = ['GPTBot', 'OAI-SearchBot', 'ClaudeBot', 'PerplexityBot', 'Google-Extended'];
        foreach ($aiBots as $bot) {
            $lines[] = "User-agent: {$bot}";
            $lines[] = $allowAi ? 'Allow: /' : 'Disallow: /';
            if ($allowAi) {
                $lines[] = 'Disallow: /admin';
                $lines[] = 'Disallow: /mon-espace';
                $lines[] = 'Disallow: /proposition';
                $lines[] = 'Disallow: /commander';
            }
            $lines[] = '';
        }

        if ($extra !== '') {
            $lines[] = $extra;
            $lines[] = '';
        }

        $lines[] = 'Sitemap: '.$baseUrl.'/sitemap.xml';

        return implode("\n", $lines)."\n";
    }

    public function llmsTxt(): string
    {
        $site = SiteSetting::allKeyed();
        $baseUrl = $this->baseUrl();
        $name = $site['site_name'] ?: 'Zayn LONDJI';
        $desc = $site['default_meta_description'] ?: '';

        $lines = [
            "# {$name}",
            '',
            "> {$desc}",
            '',
            '## Pages principales',
            "- [Accueil]({$baseUrl}/) : Positionnement, offres, méthode et preuves clients",
            "- [Services]({$baseUrl}/services) : SEO, Google Ads & Meta Ads, développement web WordPress/Drupal, ERP métier Laravel et automatisations IA",
            "- [Études de cas]({$baseUrl}/etudes-de-cas) : Réalisations clients concrètes",
            "- [Formations]({$baseUrl}/formations) : Programmes pratiques SEO, Ads & IA",
            "- [Blog]({$baseUrl}/blog) : Guides et analyses terrain",
            "- [À propos]({$baseUrl}/a-propos) : Parcours et posture",
            "- [Contact]({$baseUrl}/contact) : Prise de contact et échange découverte",
            '',
        ];

        if (Schema::hasTable('case_studies')) {
            $cases = CaseStudy::published()->orderBy('sort_order')->get();
            if ($cases->isNotEmpty()) {
                $lines[] = '## Études de cas';
                foreach ($cases as $case) {
                    $lines[] = "- [{$case->client_name} — {$case->title}]({$baseUrl}/etudes-de-cas/{$case->slug})";
                }
                $lines[] = '';
            }
        }

        if (Schema::hasTable('courses')) {
            $courses = Course::published()->orderByDesc('id')->get();
            if ($courses->isNotEmpty()) {
                $lines[] = '## Formations';
                foreach ($courses as $course) {
                    $lines[] = "- [{$course->title}]({$baseUrl}/formations/{$course->slug})";
                }
                $lines[] = '';
            }
        }

        if (Schema::hasTable('posts')) {
            $posts = Post::published()->latest('published_at')->take(10)->get();
            if ($posts->isNotEmpty()) {
                $lines[] = '## Derniers articles';
                foreach ($posts as $post) {
                    $lines[] = "- [{$post->title}]({$baseUrl}/blog/{$post->slug})";
                }
                $lines[] = '';
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @return array{
     *   score: int,
     *   grade: string,
     *   indexable_urls_count: int,
     *   active_redirects_count: int,
     *   noindex_count: int,
     *   checks: array<int, array{ok: bool, label: string, detail: string}>,
     *   issues: array<int, array{severity: string, category: string, title: string, detail: string, edit_url: ?string}>
     * }
     */
    public function auditReport(): array
    {
        $site = SiteSetting::allKeyed();
        $issues = [];
        $checks = [];
        $noindexCount = 0;

        $ogPath = (string) ($site['seo_default_og_image'] ?? '');
        $ogOk = $ogPath !== '' && (
            preg_match('/^https?:\/\//i', $ogPath) === 1
            || is_file(public_path(ltrim($ogPath, '/')))
            || is_file(storage_path('app/public/'.ltrim($ogPath, '/')))
        );
        $checks[] = [
            'ok' => $ogOk,
            'label' => 'Image Open Graph par défaut (1200×630)',
            'detail' => $ogOk ? 'Configurée et accessible.' : 'Définissez une image OG dans l’onglet Open Graph.',
        ];
        if (! $ogOk) {
            $issues[] = [
                'severity' => 'warning',
                'category' => 'Global',
                'title' => 'Image Open Graph par défaut manquante',
                'detail' => 'Les partages sur LinkedIn, WhatsApp et X seront moins attractifs.',
                'edit_url' => url('/'.config('app.admin_path').'/seo-manager'),
            ];
        }

        $gscOk = filled($site['seo_google_verification'] ?? null) || str_contains((string) ($site['head_scripts'] ?? ''), 'google-site-verification');
        $checks[] = [
            'ok' => $gscOk,
            'label' => 'Vérification Google Search Console',
            'detail' => $gscOk ? 'Balise de vérification détectée.' : 'Ajoutez le code dans l’onglet Open Graph & Vérification.',
        ];

        $staticDefs = [
            'Accueil' => ['default_meta_title', 'default_meta_description'],
            'Services' => ['seo_page_services_title', 'seo_page_services_description'],
            'Études de cas' => ['seo_page_case_studies_title', 'seo_page_case_studies_description'],
            'Formations' => ['seo_page_courses_title', 'seo_page_courses_description'],
            'Blog' => ['seo_page_blog_title', 'seo_page_blog_description'],
            'À propos' => ['seo_page_about_title', 'seo_page_about_description'],
            'Contact' => ['seo_page_contact_title', 'seo_page_contact_description'],
        ];

        $allTitles = [];
        $staticOk = true;
        foreach ($staticDefs as $label => [$titleKey, $descKey]) {
            $t = trim((string) ($site[$titleKey] ?? ''));
            $d = trim((string) ($site[$descKey] ?? ''));
            $tLen = mb_strlen($t);
            $dLen = mb_strlen($d);

            if ($t !== '') {
                $allTitles[] = ['title' => mb_strtolower($t), 'label' => "Page {$label}", 'url' => url('/'.config('app.admin_path').'/seo-manager')];
            }

            if ($tLen < 25 || $tLen > 65) {
                $staticOk = false;
                $issues[] = [
                    'severity' => 'warning',
                    'category' => 'Page fixe',
                    'title' => "Meta Title à ajuster : {$label} ({$tLen} car.)",
                    'detail' => 'Visez 45 à 60 caractères pour éviter toute troncature dans Google.',
                    'edit_url' => url('/'.config('app.admin_path').'/seo-manager'),
                ];
            }

            if ($dLen < 80 || $dLen > 170) {
                $staticOk = false;
                $issues[] = [
                    'severity' => 'info',
                    'category' => 'Page fixe',
                    'title' => "Meta Description à affiner : {$label} ({$dLen} car.)",
                    'detail' => 'Visez 120 à 160 caractères pour un meilleur taux de clic.',
                    'edit_url' => url('/'.config('app.admin_path').'/seo-manager'),
                ];
            }
        }
        $checks[] = [
            'ok' => $staticOk,
            'label' => 'Titres & descriptions des 7 pages principales',
            'detail' => $staticOk ? 'Toutes les pages fixes sont dans la cible.' : 'Quelques longueurs peuvent être optimisées.',
        ];

        $sitemapEntries = $this->sitemapEntries();
        $sitemapOk = count($sitemapEntries) >= 7;
        $checks[] = [
            'ok' => $sitemapOk,
            'label' => 'Sitemap XML dynamique (/sitemap.xml)',
            'detail' => count($sitemapEntries).' URL(s) indexables exposées.',
        ];

        $checks[] = [
            'ok' => true,
            'label' => 'Robots.txt dynamique & Schema.org @graph',
            'detail' => 'Zones privées exclues, données structurées actives sur le site.',
        ];

        // Audit Posts
        if (Schema::hasTable('posts')) {
            Post::published()->get()->each(function (Post $post) use (&$issues, &$allTitles, &$noindexCount): void {
                if ($post->robots_noindex) {
                    $noindexCount++;

                    return;
                }
                $editUrl = url('/'.config('app.admin_path').'/posts/'.$post->slug.'/edit');
                $effectiveTitle = trim((string) ($post->meta_title ?: $post->title));
                $effectiveDesc = trim((string) ($post->meta_description ?: $post->excerpt));
                $allTitles[] = ['title' => mb_strtolower($effectiveTitle), 'label' => "Article : {$post->title}", 'url' => $editUrl];

                if (blank($post->meta_description) && mb_strlen($effectiveDesc) < 90) {
                    $issues[] = [
                        'severity' => 'warning',
                        'category' => 'Blog',
                        'title' => "Article sans Meta Description : {$post->title}",
                        'detail' => 'Rédigez une description (125–160 car.) pour maîtriser l’extrait Google.',
                        'edit_url' => $editUrl,
                    ];
                }
                if (blank($post->cover_image)) {
                    $issues[] = [
                        'severity' => 'info',
                        'category' => 'Blog',
                        'title' => "Image de couverture manquante : {$post->title}",
                        'detail' => 'Recommandée pour Google Discover et le partage social.',
                        'edit_url' => $editUrl,
                    ];
                } elseif (blank($post->cover_image_alt)) {
                    $issues[] = [
                        'severity' => 'info',
                        'category' => 'Blog',
                        'title' => "Texte Alt manquant : {$post->title}",
                        'detail' => 'Ajoutez une description alternative SEO à l’image de couverture.',
                        'edit_url' => $editUrl,
                    ];
                }
                if (blank($post->focus_keyword)) {
                    $issues[] = [
                        'severity' => 'info',
                        'category' => 'Blog',
                        'title' => "Mot-clé cible non défini : {$post->title}",
                        'detail' => 'Définissez un Focus Keyword dans l’onglet SEO.',
                        'edit_url' => $editUrl,
                    ];
                }
            });
        }

        // Audit Case Studies
        if (Schema::hasTable('case_studies')) {
            CaseStudy::published()->get()->each(function (CaseStudy $caseStudy) use (&$issues, &$allTitles, &$noindexCount): void {
                if ($caseStudy->robots_noindex) {
                    $noindexCount++;

                    return;
                }
                $editUrl = url('/'.config('app.admin_path').'/case-studies/'.$caseStudy->slug.'/edit');
                $effectiveTitle = $caseStudy->resolvedMetaTitle();
                $allTitles[] = ['title' => mb_strtolower($effectiveTitle), 'label' => "Étude : {$caseStudy->client_name}", 'url' => $editUrl];

                if (blank($caseStudy->meta_title)) {
                    $issues[] = [
                        'severity' => 'info',
                        'category' => 'Étude de cas',
                        'title' => "Meta Title auto utilisé : {$caseStudy->client_name}",
                        'detail' => 'Personnalisez-le pour cibler des requêtes métier précises.',
                        'edit_url' => $editUrl,
                    ];
                }
                if (blank($caseStudy->meta_description) && mb_strlen((string) $caseStudy->summary) < 80) {
                    $issues[] = [
                        'severity' => 'warning',
                        'category' => 'Étude de cas',
                        'title' => "Description trop courte : {$caseStudy->client_name}",
                        'detail' => 'Ajoutez une Meta Description de 125–160 caractères.',
                        'edit_url' => $editUrl,
                    ];
                }
            });
        }

        // Audit Courses
        if (Schema::hasTable('courses')) {
            Course::published()->get()->each(function (Course $course) use (&$issues, &$allTitles, &$noindexCount): void {
                if ($course->robots_noindex) {
                    $noindexCount++;

                    return;
                }
                $editUrl = url('/'.config('app.admin_path').'/courses/'.$course->slug.'/edit');
                $allTitles[] = ['title' => mb_strtolower($course->resolvedMetaTitle()), 'label' => "Formation : {$course->title}", 'url' => $editUrl];

                if (blank($course->meta_title)) {
                    $issues[] = [
                        'severity' => 'info',
                        'category' => 'Formation',
                        'title' => "Meta Title auto utilisé : {$course->title}",
                        'detail' => 'Optimisez le titre SEO pour capter la recherche organique.',
                        'edit_url' => $editUrl,
                    ];
                }
                if (blank($course->cover_image)) {
                    $issues[] = [
                        'severity' => 'info',
                        'category' => 'Formation',
                        'title' => "Image de couverture manquante : {$course->title}",
                        'detail' => 'Ajoutez une image 16:9 pour les aperçus sociaux et le schéma Course.',
                        'edit_url' => $editUrl,
                    ];
                }
            });
        }

        // Duplicate Titles Check
        $groupedTitles = collect($allTitles)->groupBy('title')->filter(fn ($group) => $group->count() > 1);
        foreach ($groupedTitles as $group) {
            $labels = $group->pluck('label')->implode(', ');
            $issues[] = [
                'severity' => 'error',
                'category' => 'Doublon',
                'title' => 'Meta Title dupliqué détecté',
                'detail' => "Partagé par : {$labels}",
                'edit_url' => $group->first()['url'] ?? null,
            ];
        }

        $penalties = 0;
        foreach ($issues as $issue) {
            $penalties += match ($issue['severity']) {
                'error' => 10,
                'warning' => 4,
                default => 1,
            };
        }
        $score = max(0, min(100, 100 - $penalties));
        $grade = match (true) {
            $score >= 90 => 'Excellent',
            $score >= 75 => 'Bon',
            $score >= 55 => 'À améliorer',
            default => 'Critique',
        };

        $activeRedirects = Schema::hasTable('redirects')
            ? Redirect::query()->where('is_active', true)->count()
            : 0;

        return [
            'score' => $score,
            'grade' => $grade,
            'indexable_urls_count' => count($sitemapEntries),
            'active_redirects_count' => $activeRedirects,
            'noindex_count' => $noindexCount,
            'checks' => $checks,
            'issues' => $issues,
        ];
    }
}
