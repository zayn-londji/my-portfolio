<?php

namespace App\Models;

use App\Models\Concerns\TracksSlugRedirects;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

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
        'category',
        'summary',
        'challenge',
        'solution',
        'deliverables',
        'metrics',
        'cover_image',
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
            'deliverables' => 'array',
            'metrics' => 'array',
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
            'keywords' => ! empty($this->deliverables) ? implode(', ', (array) $this->deliverables) : null,
        ]);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
