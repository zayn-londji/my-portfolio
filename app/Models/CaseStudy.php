<?php

namespace App\Models;

use App\Models\Concerns\TracksSlugRedirects;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CaseStudy extends Model
{
    use TracksSlugRedirects;
    use SoftDeletes;

    public static function seoPathPrefix(): string
    {
        return '/etudes-de-cas';
    }
    protected $fillable = [
        'slug',
        'title',
        'client_name',
        'industry',
        'timeline',
        'role',
        'location',
        'category',
        'summary',
        'challenge',
        'solution',
        'results',
        'key_steps',
        'deliverables',
        'tools',
        'metrics',
        'cover_image',
        'gallery',
        'video_url',
        'website_url',
        'quote_text',
        'quote_author',
        'quote_role',
        'quote_avatar',
        'is_featured',
        'is_hero_featured',
        'show_on_home',
        'hero_badge',
        'sort_order',
        'published_at',
        'meta_title',
        'meta_description',
        'focus_keyword',
        'canonical_url',
        'og_image',
        'robots_noindex',
    ];

    protected function casts(): array
    {
        return [
            'key_steps' => 'array',
            'deliverables' => 'array',
            'tools' => 'array',
            'metrics' => 'array',
            'gallery' => 'array',
            'is_featured' => 'boolean',
            'is_hero_featured' => 'boolean',
            'show_on_home' => 'boolean',
            'robots_noindex' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $caseStudy): void {
            if ($caseStudy->is_hero_featured) {
                static::query()
                    ->whereKeyNot($caseStudy->getKey())
                    ->where('is_hero_featured', true)
                    ->update(['is_hero_featured' => false]);
            }

            if ($caseStudy->is_featured) {
                static::query()
                    ->whereKeyNot($caseStudy->getKey())
                    ->where('is_featured', true)
                    ->update(['is_featured' => false]);
            }
        });
    }

    public function renderMarkdown(?string $markdown): string
    {
        $text = trim((string) $markdown);
        if ($text === '') {
            return '';
        }

        return Str::markdown($text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function challengeHtml(): string
    {
        return $this->renderMarkdown($this->challenge);
    }

    public function solutionHtml(): string
    {
        return $this->renderMarkdown($this->solution);
    }

    public function resultsHtml(): string
    {
        return $this->renderMarkdown($this->results);
    }

    public function quoteInitials(): string
    {
        $author = trim((string) $this->quote_author);
        if ($author === '') {
            return 'ZL';
        }

        $parts = preg_split('/\s+/u', $author) ?: [];
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function resolvedMetaTitle(): string
    {
        if (filled($this->meta_title)) {
            return (string) $this->meta_title;
        }

        return app(\App\Services\SeoService::class)->fitTitle(
            (string) $this->client_name,
            ' — Étude de cas | Zayn LONDJI',
            ' | Zayn LONDJI'
        );
    }

    public function resolvedMetaDescription(): string
    {
        if (filled($this->meta_description)) {
            return (string) $this->meta_description;
        }

        return app(\App\Services\SeoService::class)->fitDescription(
            (string) $this->summary,
            (string) ($this->challenge ?: $this->solution)
        );
    }

    public function ogImageUrl(): ?string
    {
        return app(\App\Services\SeoService::class)->resolveImageUrl($this->og_image ?: $this->cover_image);
    }

    public function jsonLd(): array
    {
        $seo = app(\App\Services\SeoService::class);
        $url = $this->canonical_url ?: route('case-studies.show', $this);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'CreativeWork',
            'name' => $this->title,
            'headline' => $this->resolvedMetaTitle(),
            'description' => $this->resolvedMetaDescription(),
            'image' => $this->ogImageUrl(),
            'url' => $url,
            'inLanguage' => 'fr-FR',
            'datePublished' => $this->published_at?->toIso8601String(),
            'dateModified' => $this->updated_at?->toIso8601String(),
            'author' => [
                '@id' => $seo->baseUrl().'/#person',
            ],
            'about' => [
                '@type' => 'Organization',
                'name' => $this->client_name,
                'description' => $this->industry,
            ],
            'keywords' => ($keywords = array_values(array_unique(array_filter(array_merge(
                (array) ($this->deliverables ?? []),
                (array) ($this->tools ?? []),
            ))))) !== [] ? implode(', ', $keywords) : null,
        ]);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
