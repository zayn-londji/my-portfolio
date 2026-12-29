<?php

namespace App\Services;

use App\Models\CaseStudy;
use App\Models\Course;
use App\Models\Post;
use App\Models\Redirect;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ContentSeoAnalyzer
{
    /** @var list<string> */
    private const STOP_WORDS = [
        'dans', 'pour', 'avec', 'sans', 'plus', 'moins', 'tout', 'tous', 'toute', 'toutes',
        'vous', 'nous', 'leur', 'leurs', 'elle', 'elles', 'mais', 'donc', 'comme', 'etre',
        'avoir', 'faire', 'entre', 'vers', 'chez', 'sous', 'bien', 'aussi', 'alors', 'cette',
        'sont', 'etre', 'dont', 'quels', 'quelle', 'quelles', 'quel', 'pourquoi', 'comment',
        'quand', 'votre', 'notre', 'cela', 'ceci', 'ainsi', 'tres', 'peut', 'doit', 'avant',
        'apres', 'pendant', 'depuis', 'autre', 'autres', 'meme', 'encore', 'toujours', 'jamais',
        'zayn', 'londji', 'article', 'etude', 'formation', 'page', 'site',
    ];

    /**
     * @return array{
     *   internal_count: int,
     *   external_count: int,
     *   internal_links: list<array{anchor: string, url: string, path: string}>,
     *   external_links: list<array{anchor: string, url: string, host: string}>
     * }
     */
    public function analyzeLinks(string $content): array
    {
        $baseHost = $this->normalizeHost((string) parse_url(app(SeoService::class)->baseUrl(), PHP_URL_HOST));
        $rawLinks = [];

        // Markdown links (exclude images via negative lookbehind)
        if (preg_match_all('/(?<!!)\[([^\]]+)\]\(([^)\s]+)(?:\s+"[^"]*")?\)/u', $content, $mdMatches, PREG_SET_ORDER)) {
            foreach ($mdMatches as $m) {
                $rawLinks[] = [
                    'anchor' => trim(strip_tags($m[1])),
                    'url' => trim($m[2]),
                ];
            }
        }

        // HTML anchor tags
        if (preg_match_all('/<a\b[^>]*\bhref\s*=\s*["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', $content, $htmlMatches, PREG_SET_ORDER)) {
            foreach ($htmlMatches as $m) {
                $rawLinks[] = [
                    'anchor' => trim(strip_tags($m[2])),
                    'url' => trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                ];
            }
        }

        $internal = [];
        $external = [];
        $seenInternal = [];
        $seenExternal = [];

        foreach ($rawLinks as $link) {
            $url = $link['url'];
            $anchor = $link['anchor'] !== '' ? $link['anchor'] : $url;

            if ($url === '' || str_starts_with($url, '#')) {
                continue;
            }

            if (preg_match('/^(?:mailto|tel|javascript|data):/i', $url) === 1) {
                continue;
            }

            if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
                $path = Redirect::normalizePath($url);
                $key = $path.'|'.mb_strtolower($anchor);
                if (! isset($seenInternal[$key])) {
                    $seenInternal[$key] = true;
                    $internal[] = ['anchor' => $anchor, 'url' => $url, 'path' => $path];
                }

                continue;
            }

            if (preg_match('/^https?:\/\//i', $url) === 1) {
                $host = $this->normalizeHost((string) parse_url($url, PHP_URL_HOST));
                if ($host === '') {
                    continue;
                }

                if ($baseHost !== '' && $host === $baseHost) {
                    $path = Redirect::normalizePath($url);
                    $key = $path.'|'.mb_strtolower($anchor);
                    if (! isset($seenInternal[$key])) {
                        $seenInternal[$key] = true;
                        $internal[] = ['anchor' => $anchor, 'url' => $url, 'path' => $path];
                    }
                } else {
                    $key = mb_strtolower($url).'|'.mb_strtolower($anchor);
                    if (! isset($seenExternal[$key])) {
                        $seenExternal[$key] = true;
                        $external[] = ['anchor' => $anchor, 'url' => $url, 'host' => $host];
                    }
                }
            }
        }

        return [
            'internal_count' => count($internal),
            'external_count' => count($external),
            'internal_links' => $internal,
            'external_links' => $external,
        ];
    }

    /**
     * @return array{
     *   words: int,
     *   reading_minutes: int,
     *   h2_count: int,
     *   h3_count: int,
     *   images_count: int,
     *   images_missing_alt: int,
     *   internal_count: int,
     *   external_count: int,
     *   internal_links: list<array{anchor: string, url: string, path: string}>,
     *   external_links: list<array{anchor: string, url: string, host: string}>
     * }
     */
    public function analyzeContentMetrics(string $content): array
    {
        $plain = trim(strip_tags(preg_replace('/!\[[^\]]*\]\([^)]+\)/u', ' ', $content) ?? $content));
        $plain = trim(preg_replace('/\[([^\]]+)\]\([^)]+\)/u', '$1', $plain) ?? $plain);
        $plain = trim(preg_replace('/[#*_`>~]+/u', ' ', $plain) ?? $plain);
        $words = $plain === '' ? 0 : count(preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        $h2Count = (int) preg_match_all('/^##\s+/m', $content) + (int) preg_match_all('/<h2\b/i', $content);
        $h3Count = (int) preg_match_all('/^###\s+/m', $content) + (int) preg_match_all('/<h3\b/i', $content);

        $imagesCount = 0;
        $imagesMissingAlt = 0;

        if (preg_match_all('/!\[([^\]]*)\]\([^)]+\)/u', $content, $mdImgs, PREG_SET_ORDER)) {
            foreach ($mdImgs as $img) {
                $imagesCount++;
                if (trim($img[1]) === '') {
                    $imagesMissingAlt++;
                }
            }
        }

        if (preg_match_all('/<img\b([^>]*)>/i', $content, $htmlImgs, PREG_SET_ORDER)) {
            foreach ($htmlImgs as $img) {
                $imagesCount++;
                if (preg_match('/\balt\s*=\s*["\']([^"\']+)["\']/i', $img[1], $altMatch) !== 1 || trim($altMatch[1]) === '') {
                    $imagesMissingAlt++;
                }
            }
        }

        $links = $this->analyzeLinks($content);

        return array_merge([
            'words' => $words,
            'reading_minutes' => max(1, (int) ceil($words / 200)),
            'h2_count' => $h2Count,
            'h3_count' => $h3Count,
            'images_count' => $imagesCount,
            'images_missing_alt' => $imagesMissingAlt,
        ], $links);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *   score: int,
     *   passed_count: int,
     *   total_count: int,
     *   grade: string,
     *   title_length: int,
     *   description_length: int,
     *   keyword_count: int,
     *   keyword_density: float,
     *   metrics: array<string, mixed>,
     *   checks: list<array{ok: bool, label: string}>
     * }
     */
    public function analyzePostData(array $data): array
    {
        $title = trim((string) ($data['meta_title'] ?? '')) ?: trim((string) ($data['title'] ?? ''));
        $slug = trim((string) ($data['slug'] ?? ''));
        $description = trim((string) ($data['meta_description'] ?? '')) ?: trim((string) ($data['excerpt'] ?? ''));
        $body = (string) ($data['content_markdown'] ?? '');
        $kw = trim((string) ($data['focus_keyword'] ?? ''));
        $kwLower = mb_strtolower($kw);
        $hasCoverAndAlt = filled($data['cover_image'] ?? null) && filled($data['cover_image_alt'] ?? null);

        $metrics = $this->analyzeContentMetrics($body);
        $titleLen = mb_strlen($title);
        $descLen = mb_strlen($description);

        $paragraphs = preg_split("/\R{2,}/", trim($body)) ?: [''];
        $intro = mb_strtolower(strip_tags((string) ($paragraphs[0] ?? '')));
        $bodyLower = mb_strtolower(strip_tags($body));

        $kwCount = $kwLower !== '' ? mb_substr_count($bodyLower, $kwLower) : 0;
        $kwWordCount = $kwLower !== '' ? max(1, count(preg_split('/\s+/u', $kwLower, -1, PREG_SPLIT_NO_EMPTY) ?: [''])) : 1;
        $kwDensity = ($metrics['words'] > 0 && $kwCount > 0)
            ? round((($kwCount * $kwWordCount) / $metrics['words']) * 100, 1)
            : 0.0;

        $checks = [
            [
                'ok' => $titleLen >= 40 && $titleLen <= 60,
                'label' => "Meta Title optimal ({$titleLen} car. · cible 40–60)",
            ],
            [
                'ok' => $descLen >= 115 && $descLen <= 160,
                'label' => "Meta Description optimale ({$descLen} car. · cible 115–160)",
            ],
            [
                'ok' => $kwLower !== '' && str_contains(mb_strtolower($title), $kwLower),
                'label' => $kwLower === '' ? 'Définir un mot-clé principal (Focus Keyword)' : 'Mot-clé présent dans le titre',
            ],
            [
                'ok' => $kwLower !== '' && (str_contains(mb_strtolower($slug), Str::slug($kwLower)) || str_contains($intro, $kwLower)),
                'label' => 'Mot-clé présent dans le slug ou l’introduction',
            ],
            [
                'ok' => $metrics['h2_count'] >= 1 && $metrics['words'] >= 300,
                'label' => "Structure H2 + contenu riche ({$metrics['words']} mots · {$metrics['h2_count']} H2)",
            ],
            [
                'ok' => $hasCoverAndAlt,
                'label' => 'Image de couverture + texte Alt SEO renseignés',
            ],
            [
                'ok' => $metrics['internal_count'] >= 1,
                'label' => "Maillage interne ({$metrics['internal_count']} lien(s) interne(s))",
            ],
            [
                'ok' => $metrics['external_count'] >= 1,
                'label' => "Liens externes / sources ({$metrics['external_count']} lien(s) externe(s))",
            ],
        ];

        return $this->finalizeReport($checks, $metrics, $titleLen, $descLen, $kwCount, $kwDensity);
    }

    /**
     * @return array<string, mixed>
     */
    public function analyzePost(Post $post): array
    {
        return $this->analyzePostData([
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'content_markdown' => $post->content_markdown,
            'meta_title' => $post->resolvedMetaTitle(),
            'meta_description' => $post->resolvedMetaDescription(),
            'focus_keyword' => $post->focus_keyword,
            'cover_image' => $post->cover_image,
            'cover_image_alt' => $post->cover_image_alt,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function analyzeCaseStudyData(array $data): array
    {
        $client = trim((string) ($data['client_name'] ?? '')) ?: 'Client';
        $title = trim((string) ($data['meta_title'] ?? '')) ?: app(SeoService::class)->fitTitle($client, ' — Étude de cas | Zayn LONDJI', ' | Zayn LONDJI');
        $description = trim((string) ($data['meta_description'] ?? '')) ?: app(SeoService::class)->fitDescription((string) ($data['summary'] ?? ''), (string) ($data['challenge'] ?? ''));
        $kw = mb_strtolower(trim((string) ($data['focus_keyword'] ?? '')));
        $hasCover = filled($data['og_image'] ?? null) || filled($data['cover_image'] ?? null);

        $parts = [
            (string) ($data['summary'] ?? ''),
            (string) ($data['challenge'] ?? ''),
            (string) ($data['solution'] ?? ''),
            (string) ($data['results'] ?? ''),
        ];

        if (is_array($data['key_steps'] ?? null)) {
            foreach ($data['key_steps'] as $step) {
                if (is_array($step)) {
                    $parts[] = trim((string) ($step['title'] ?? ''));
                    $parts[] = trim((string) ($step['detail'] ?? ''));
                }
            }
        }

        $combined = implode("\n\n", array_filter($parts));

        if (filled($data['website_url'] ?? null) && preg_match('/^https?:\/\//i', (string) $data['website_url']) === 1) {
            $combined .= "\n\n[Site client](".trim((string) $data['website_url']).')';
        }

        $metrics = $this->analyzeContentMetrics($combined);
        $titleLen = mb_strlen($title);
        $descLen = mb_strlen($description);

        $checks = [
            ['ok' => $titleLen >= 35 && $titleLen <= 60, 'label' => "Meta Title optimal ({$titleLen} car. · cible 35–60)"],
            ['ok' => $descLen >= 110 && $descLen <= 160, 'label' => "Meta Description optimale ({$descLen} car. · cible 110–160)"],
            ['ok' => $kw !== '' && str_contains(mb_strtolower($title), $kw), 'label' => $kw === '' ? 'Définir un mot-clé principal (Focus Keyword)' : 'Mot-clé présent dans le Meta Title'],
            ['ok' => $hasCover, 'label' => 'Visuel Open Graph / couverture présent'],
            ['ok' => $metrics['internal_count'] >= 1, 'label' => "Lien interne dans le contenu ({$metrics['internal_count']})"],
        ];

        return $this->finalizeReport($checks, $metrics, $titleLen, $descLen, 0, 0.0);
    }

    /**
     * @return array<string, mixed>
     */
    public function analyzeCaseStudy(CaseStudy $caseStudy): array
    {
        return $this->analyzeCaseStudyData([
            'client_name' => $caseStudy->client_name,
            'summary' => $caseStudy->summary,
            'challenge' => $caseStudy->challenge,
            'solution' => $caseStudy->solution,
            'results' => $caseStudy->results,
            'key_steps' => $caseStudy->key_steps,
            'website_url' => $caseStudy->website_url,
            'meta_title' => $caseStudy->resolvedMetaTitle(),
            'meta_description' => $caseStudy->resolvedMetaDescription(),
            'focus_keyword' => $caseStudy->focus_keyword,
            'cover_image' => $caseStudy->cover_image,
            'og_image' => $caseStudy->og_image,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function analyzeCourseData(array $data): array
    {
        $baseTitle = trim((string) ($data['title'] ?? '')) ?: 'Formation';
        $title = trim((string) ($data['meta_title'] ?? '')) ?: app(SeoService::class)->fitTitle($baseTitle, ' — Formation | Zayn LONDJI', ' | Zayn LONDJI');
        $description = trim((string) ($data['meta_description'] ?? '')) ?: app(SeoService::class)->fitDescription((string) ($data['subtitle'] ?? ''), (string) ($data['description'] ?? ''));
        $kw = mb_strtolower(trim((string) ($data['focus_keyword'] ?? '')));
        $hasCover = filled($data['og_image'] ?? null) || filled($data['cover_image'] ?? null);

        $combined = implode("\n\n", array_filter([
            (string) ($data['subtitle'] ?? ''),
            (string) ($data['description'] ?? ''),
        ]));

        $metrics = $this->analyzeContentMetrics($combined);
        $titleLen = mb_strlen($title);
        $descLen = mb_strlen($description);

        $checks = [
            ['ok' => $titleLen >= 35 && $titleLen <= 60, 'label' => "Meta Title optimal ({$titleLen} car. · cible 35–60)"],
            ['ok' => $descLen >= 110 && $descLen <= 160, 'label' => "Meta Description optimale ({$descLen} car. · cible 110–160)"],
            ['ok' => $kw !== '' && str_contains(mb_strtolower($title), $kw), 'label' => $kw === '' ? 'Définir un mot-clé principal (Focus Keyword)' : 'Mot-clé présent dans le Meta Title'],
            ['ok' => $hasCover, 'label' => 'Image de couverture / Open Graph renseignée'],
            ['ok' => $metrics['internal_count'] >= 1, 'label' => "Lien interne dans le contenu ({$metrics['internal_count']})"],
        ];

        return $this->finalizeReport($checks, $metrics, $titleLen, $descLen, 0, 0.0);
    }

    /**
     * @return array<string, mixed>
     */
    public function analyzeCourse(Course $course): array
    {
        return $this->analyzeCourseData([
            'title' => $course->title,
            'subtitle' => $course->subtitle,
            'description' => $course->description,
            'meta_title' => $course->resolvedMetaTitle(),
            'meta_description' => $course->resolvedMetaDescription(),
            'focus_keyword' => $course->focus_keyword,
            'cover_image' => $course->cover_image,
            'og_image' => $course->og_image,
        ]);
    }

    /**
     * @param  list<string>  $tags
     * @return list<array{type: string, title: string, url: string, reason: string, already_linked: bool, markdown: string}>
     */
    public function suggestInternalLinks(
        string $title,
        string $content,
        string $category = '',
        array $tags = [],
        string $focusKeyword = '',
        ?string $excludePath = null,
        int $limit = 6
    ): array {
        $links = $this->analyzeLinks($content);
        $linkedPaths = array_column($links['internal_links'], 'path');
        $normalizedExclude = $excludePath !== null ? Redirect::normalizePath($excludePath) : null;

        $sourceText = implode(' ', [
            $title,
            $focusKeyword,
            $category,
            implode(' ', array_filter(array_map('strval', $tags))),
            mb_substr(strip_tags($content), 0, 600),
        ]);
        $sourceTokens = $this->tokenize($sourceText);
        $kwNormalized = $this->normalizeText($focusKeyword);

        $candidates = [];

        if (Schema::hasTable('posts')) {
            Post::published()->get(['title', 'slug', 'category', 'tags', 'focus_keyword'])->each(function (Post $post) use (&$candidates): void {
                $candidates[] = [
                    'type' => 'Article',
                    'title' => $post->title,
                    'anchor' => Str::limit($post->title, 58, ''),
                    'url' => '/blog/'.$post->slug,
                    'text' => $post->title.' '.$post->category.' '.implode(' ', (array) ($post->tags ?? [])).' '.$post->focus_keyword,
                    'is_pillar' => false,
                ];
            });
        }

        if (Schema::hasTable('case_studies')) {
            CaseStudy::published()->get(['client_name', 'title', 'slug', 'category', 'industry'])->each(function (CaseStudy $case) use (&$candidates): void {
                $candidates[] = [
                    'type' => 'Étude de cas',
                    'title' => $case->client_name.' — '.Str::limit($case->title, 52),
                    'anchor' => 'étude de cas '.$case->client_name,
                    'url' => '/etudes-de-cas/'.$case->slug,
                    'text' => $case->client_name.' '.$case->title.' '.$case->category.' '.$case->industry,
                    'is_pillar' => false,
                ];
            });
        }

        if (Schema::hasTable('courses')) {
            Course::published()->get(['title', 'slug', 'subtitle', 'level'])->each(function (Course $course) use (&$candidates): void {
                $candidates[] = [
                    'type' => 'Formation',
                    'title' => $course->title,
                    'anchor' => $course->title,
                    'url' => '/formations/'.$course->slug,
                    'text' => $course->title.' '.$course->subtitle.' '.$course->level,
                    'is_pillar' => false,
                ];
            });
        }

        // Core pillar pages
        $pillars = [
            ['type' => 'Page pilier', 'title' => 'Services SEO, Web & Automatisation', 'anchor' => 'mes services digitaux', 'url' => '/services', 'text' => 'seo google ads meta ads wordpress drupal laravel erp crm automatisation ia data', 'is_pillar' => true],
            ['type' => 'Page pilier', 'title' => 'Études de cas & Réalisations', 'anchor' => 'nos études de cas', 'url' => '/etudes-de-cas', 'text' => 'etudes cas realisations clients resultats seo web erp', 'is_pillar' => true],
            ['type' => 'Page pilier', 'title' => 'Catalogue des formations', 'anchor' => 'mes formations SEO et IA', 'url' => '/formations', 'text' => 'formations seo acquisition mcp automatisation ia video motion', 'is_pillar' => true],
            ['type' => 'Conversion', 'title' => 'Contact & Échange découverte', 'anchor' => 'discuter de votre projet', 'url' => '/contact', 'text' => 'contact audit accompagnement devis projet', 'is_pillar' => true],
        ];
        $candidates = array_merge($candidates, $pillars);

        $scored = [];
        foreach ($candidates as $candidate) {
            $path = Redirect::normalizePath($candidate['url']);
            if ($normalizedExclude !== null && $path === $normalizedExclude) {
                continue;
            }

            $candTokens = $this->tokenize($candidate['text']);
            $overlap = array_values(array_intersect($sourceTokens, $candTokens));
            $score = count($overlap) * 2;

            $candNorm = $this->normalizeText($candidate['text']);
            if ($kwNormalized !== '' && mb_strlen($kwNormalized) >= 3 && str_contains($candNorm, $kwNormalized)) {
                $score += 5;
            }

            if ($score === 0 && ! $candidate['is_pillar']) {
                continue;
            }

            if ($score === 0 && $candidate['is_pillar']) {
                $score = 1;
            }

            $reason = $overlap !== []
                ? 'Mots communs : '.implode(', ', array_slice($overlap, 0, 3))
                : 'Page stratégique recommandée';

            $scored[] = [
                'score' => $score,
                'type' => $candidate['type'],
                'title' => $candidate['title'],
                'url' => $candidate['url'],
                'reason' => $reason,
                'already_linked' => in_array($path, $linkedPaths, true),
                'markdown' => '['.$candidate['anchor'].']('.$candidate['url'].')',
            ];
        }

        usort($scored, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_map(function (array $item): array {
            unset($item['score']);

            return $item;
        }, array_slice($scored, 0, $limit));
    }

    /**
     * @param  list<array{ok: bool, label: string}>  $checks
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    private function finalizeReport(
        array $checks,
        array $metrics,
        int $titleLen,
        int $descLen,
        int $kwCount,
        float $kwDensity
    ): array {
        $total = count($checks);
        $passed = count(array_filter($checks, fn (array $c): bool => $c['ok']));
        $score = $total > 0 ? (int) round(($passed / $total) * 100) : 0;
        $grade = match (true) {
            $score >= 85 => 'Excellent',
            $score >= 65 => 'Bon',
            $score >= 45 => 'À améliorer',
            default => 'Critique',
        };

        return [
            'score' => $score,
            'passed_count' => $passed,
            'total_count' => $total,
            'grade' => $grade,
            'title_length' => $titleLen,
            'description_length' => $descLen,
            'keyword_count' => $kwCount,
            'keyword_density' => $kwDensity,
            'metrics' => $metrics,
            'checks' => $checks,
        ];
    }

    private function normalizeHost(string $host): string
    {
        $clean = strtolower(trim($host));

        return str_starts_with($clean, 'www.') ? substr($clean, 4) : $clean;
    }

    private function normalizeText(string $text): string
    {
        return Str::lower(Str::ascii(trim($text)));
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $text): array
    {
        $normalized = $this->normalizeText($text);
        $parts = preg_split('/[^a-z0-9]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $tokens = [];
        foreach ($parts as $word) {
            if (strlen($word) < 4 || in_array($word, self::STOP_WORDS, true)) {
                continue;
            }
            $tokens[$word] = true;
        }

        return array_keys($tokens);
    }
}
