<?php

namespace App\Models;

use App\Models\Concerns\TracksSlugRedirects;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Post extends Model
{
    use TracksSlugRedirects;
    use SoftDeletes;

    public static function seoPathPrefix(): string
    {
        return '/blog';
    }
    protected $fillable = [
        'slug',
        'title',
        'subtitle',
        'excerpt',
        'content_markdown',
        'category',
        'tags',
        'cover_image',
        'cover_image_alt',
        'cover_image_caption',
        'video_embed_url',
        'reading_time_minutes',
        'show_toc',
        'key_takeaways',
        'faq_items',
        'related_course_id',
        'cta_title',
        'cta_description',
        'cta_button_label',
        'cta_button_url',
        'is_premium',
        'is_featured',
        'preview_paragraphs',
        'paywall_title',
        'paywall_benefits',
        'price_cents',
        'price_xaf',
        'currency',
        'meta_title',
        'meta_description',
        'focus_keyword',
        'seo_keywords',
        'canonical_url',
        'og_image',
        'robots_noindex',
        'schema_type',
        'status',
        'published_via',
        'published_at',
        'author_id',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'seo_keywords' => 'array',
            'key_takeaways' => 'array',
            'faq_items' => 'array',
            'paywall_benefits' => 'array',
            'show_toc' => 'boolean',
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
            'robots_noindex' => 'boolean',
            'preview_paragraphs' => 'integer',
            'price_cents' => 'integer',
            'price_xaf' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function relatedCourse(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'related_course_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function renderedHtml(): string
    {
        $html = Str::markdown($this->content_markdown ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return $this->wrapTables($this->injectHeadingIds($html));
    }

    /**
     * @return array<int, array{level: int, id: string, text: string}>
     */
    public function tableOfContents(): array
    {
        $items = [];
        $seen = [];
        $html = Str::markdown($this->content_markdown ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        if (preg_match_all('/<h([23])>(.*?)<\/h\1>/is', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $text = trim(strip_tags($m[2]));
                if ($text === '') {
                    continue;
                }
                $base = Str::slug($text) ?: 'section';
                $id = $base;
                $i = 2;
                while (in_array($id, $seen, true)) {
                    $id = $base.'-'.$i++;
                }
                $seen[] = $id;

                $items[] = [
                    'level' => (int) $m[1],
                    'id' => $id,
                    'text' => $text,
                ];
            }
        }

        return $items;
    }

    /**
     * @return array{
     *   html: string,
     *   free_heading_ids: list<string>,
     *   preview_words: int,
     *   total_words: int,
     *   preview_percent: int,
     *   total_sections: int,
     *   locked_sections: int
     * }
     */
    public function previewDetails(): array
    {
        $raw = trim((string) ($this->content_markdown ?? ''));
        $paragraphs = preg_split("/\R{2,}/", $raw) ?: [];
        $limit = max(1, (int) ($this->preview_paragraphs ?: 2));
        $previewMd = implode("\n\n", array_slice($paragraphs, 0, $limit));

        $previewRawHtml = Str::markdown($previewMd, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
        $html = $this->wrapTables($this->injectHeadingIds($previewRawHtml));

        $freeHeadingIds = [];
        if (preg_match_all('/<h[23]\s+id="([^"]+)"/i', $html, $matches)) {
            $freeHeadingIds = $matches[1];
        }

        $countWords = static function (string $md): int {
            $plain = trim(strip_tags(preg_replace('/[#*_`>~]+/u', ' ', $md) ?? $md));

            return $plain === '' ? 0 : count(preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        };

        $previewWords = $countWords($previewMd);
        $totalWords = max($previewWords, $countWords($raw));
        $previewPercent = $totalWords > 0
            ? (int) max(5, min(95, round(($previewWords / $totalWords) * 100)))
            : 25;

        $toc = $this->tableOfContents();
        $totalSections = count($toc);
        $lockedSections = count(array_filter(
            $toc,
            fn (array $item): bool => ! in_array($item['id'], $freeHeadingIds, true)
        ));

        return [
            'html' => $html,
            'free_heading_ids' => $freeHeadingIds,
            'preview_words' => $previewWords,
            'total_words' => $totalWords,
            'preview_percent' => $previewPercent,
            'total_sections' => $totalSections,
            'locked_sections' => $lockedSections,
        ];
    }

    public function previewHtml(): string
    {
        return $this->previewDetails()['html'];
    }

    private function injectHeadingIds(string $html): string
    {
        $seen = [];

        return preg_replace_callback('/<(h[23])>(.*?)<\/\1>/is', function (array $m) use (&$seen): string {
            $tag = $m[1];
            $text = trim(strip_tags($m[2]));
            $base = Str::slug($text) ?: 'section';
            $id = $base;
            $i = 2;
            while (in_array($id, $seen, true)) {
                $id = $base.'-'.$i++;
            }
            $seen[] = $id;

            return "<{$tag} id=\"{$id}\" class=\"scroll-mt-28\">{$m[2]}</{$tag}>";
        }, $html) ?? $html;
    }

    protected function wrapTables(string $html): string
    {
        return preg_replace('/(<table\b[^>]*>.*?<\/table>)/is', '<div class="article-table-wrap">$1</div>', $html) ?? $html;
    }

    public function coverImageUrl(): ?string
    {
        return app(\App\Services\SeoService::class)->resolveImageUrl($this->cover_image);
    }

    public function resolvedMetaTitle(): string
    {
        if (filled($this->meta_title)) {
            return (string) $this->meta_title;
        }

        return app(\App\Services\SeoService::class)->fitTitle(
            (string) $this->title,
            ' — Zayn LONDJI',
            ' | Zayn LONDJI'
        );
    }

    public function resolvedMetaDescription(): string
    {
        if (filled($this->meta_description)) {
            return (string) $this->meta_description;
        }

        return app(\App\Services\SeoService::class)->fitDescription(
            (string) $this->excerpt,
            (string) $this->content_markdown
        );
    }

    public function ogImageUrl(): ?string
    {
        return app(\App\Services\SeoService::class)->resolveImageUrl($this->og_image ?: $this->cover_image);
    }

    public function formattedPrice(): string
    {
        if (! $this->is_premium || ($this->price_cents <= 0 && $this->price_xaf <= 0)) {
            return 'Gratuit';
        }

        return number_format($this->price_cents / 100, 0, ',', ' ').' €';
    }

    public function formattedPriceXaf(): string
    {
        if (! $this->is_premium || $this->price_xaf <= 0) {
            return '—';
        }

        return number_format($this->price_xaf, 0, ',', ' ').' FCFA';
    }

    public function articleJsonLd(): array
    {
        $seo = app(\App\Services\SeoService::class);
        $wordCount = str_word_count(strip_tags((string) $this->content_markdown));
        $keywordsList = ! empty($this->seo_keywords) ? (array) $this->seo_keywords : (array) ($this->tags ?? []);
        $keywords = ! empty($keywordsList) ? implode(', ', array_filter($keywordsList)) : null;

        $data = array_filter([
            '@context' => 'https://schema.org',
            '@type' => $this->schema_type ?: 'BlogPosting',
            'headline' => $this->resolvedMetaTitle(),
            'description' => $this->resolvedMetaDescription(),
            'image' => $this->ogImageUrl() ?: $seo->defaultOgImageUrl(),
            'datePublished' => $this->published_at?->toIso8601String(),
            'dateModified' => $this->updated_at?->toIso8601String(),
            'inLanguage' => 'fr-FR',
            'articleSection' => $this->category,
            'wordCount' => $wordCount > 0 ? $wordCount : null,
            'keywords' => $keywords,
            'speakable' => [
                '@type' => 'SpeakableSpecification',
                'cssSelector' => ['h1', 'article p:first-of-type'],
            ],
            'author' => [
                '@type' => 'Person',
                'name' => $this->author?->name ?? 'Zayn LONDJI',
                'url' => $seo->baseUrl().'/a-propos',
            ],
            'publisher' => [
                '@type' => 'Person',
                '@id' => $seo->baseUrl().'/#person',
                'name' => 'Zayn LONDJI',
                'url' => $seo->baseUrl(),
            ],
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $this->canonical_url ?: route('blog.show', $this),
            ],
        ]);

        if ($this->is_premium) {
            $data['isAccessibleForFree'] = false;
            $data['hasPart'] = [
                '@type' => 'WebPageElement',
                'isAccessibleForFree' => false,
                'cssSelector' => '.paywall-content',
            ];
        }

        return $data;
    }

    public function faqJsonLd(): ?array
    {
        $items = collect($this->faq_items ?? [])
            ->filter(fn ($row) => filled($row['question'] ?? null) && filled($row['answer'] ?? null))
            ->values();

        if ($items->isEmpty()) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $items->map(fn ($row) => [
                '@type' => 'Question',
                'name' => $row['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $row['answer'],
                ],
            ])->all(),
        ];
    }

    /**
     * @return array{type: 'youtube'|'vimeo'|'mp4', url: string}|null
     */
    public function videoEmbed(): ?array
    {
        $url = trim((string) $this->video_embed_url);

        if ($url === '') {
            return null;
        }

        if (preg_match('/^https?:\/\/(?:www\.)?(?:youtube\.com\/watch\?.*v=|youtu\.be\/)([A-Za-z0-9_-]+)/', $url, $matches) === 1) {
            return [
                'type' => 'youtube',
                'url' => 'https://www.youtube.com/embed/'.$matches[1].'?rel=0',
            ];
        }

        if (preg_match('/^https?:\/\/(?:www\.)?vimeo\.com\/(\d+)/', $url, $matches) === 1) {
            return [
                'type' => 'vimeo',
                'url' => 'https://player.vimeo.com/video/'.$matches[1],
            ];
        }

        $parts = parse_url($url);
        $path = mb_strtolower((string) ($parts['path'] ?? ''));

        if (
            in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            && str_ends_with($path, '.mp4')
        ) {
            return [
                'type' => 'mp4',
                'url' => $url,
            ];
        }

        return null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
