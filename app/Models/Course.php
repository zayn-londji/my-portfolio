<?php

namespace App\Models;

use App\Models\Concerns\TracksSlugRedirects;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Course extends Model
{
    use TracksSlugRedirects;
    use SoftDeletes;

    public static function seoPathPrefix(): string
    {
        return '/formations';
    }
    protected $fillable = [
        'slug',
        'title',
        'subtitle',
        'description',
        'course_notes_markdown',
        'level',
        'duration_label',
        'price_cents',
        'price_xaf',
        'currency',
        'cover_image',
        'promo_video_url',
        'highlights',
        'resources',
        'modules',
        'is_published',
        'is_featured',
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
            'price_cents' => 'integer',
            'price_xaf' => 'integer',
            'highlights' => 'array',
            'resources' => 'array',
            'modules' => 'array',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'robots_noindex' => 'boolean',
        ];
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CourseReview::class)->latest();
    }

    public function renderedNotesHtml(): string
    {
        return Str::markdown($this->course_notes_markdown ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function isFree(): bool
    {
        return $this->price_cents <= 0 && $this->price_xaf <= 0;
    }

    public function formattedPrice(): string
    {
        if ($this->isFree()) {
            return 'Gratuit';
        }

        return number_format($this->price_cents / 100, 0, ',', ' ').' €';
    }

    public function formattedPriceXaf(): string
    {
        if ($this->price_xaf <= 0) {
            return '—';
        }

        return number_format($this->price_xaf, 0, ',', ' ').' FCFA';
    }

    public function formattedDualPrice(): string
    {
        if ($this->price_cents <= 0 && $this->price_xaf <= 0) {
            return 'Gratuit';
        }

        $parts = [];
        if ($this->price_cents > 0) {
            $parts[] = $this->formattedPrice();
        }
        if ($this->price_xaf > 0) {
            $parts[] = $this->formattedPriceXaf();
        }

        return implode(' · ', $parts);
    }

    public function resolvedMetaTitle(): string
    {
        if (filled($this->meta_title)) {
            return (string) $this->meta_title;
        }

        return app(\App\Services\SeoService::class)->fitTitle(
            (string) $this->title,
            ' — Formation | Zayn LONDJI',
            ' | Zayn LONDJI'
        );
    }

    public function resolvedMetaDescription(): string
    {
        if (filled($this->meta_description)) {
            return (string) $this->meta_description;
        }

        return app(\App\Services\SeoService::class)->fitDescription(
            (string) $this->subtitle,
            (string) $this->description
        );
    }

    public function coverImageUrl(): ?string
    {
        return app(\App\Services\SeoService::class)->resolveImageUrl($this->cover_image);
    }

    public function ogImageUrl(): ?string
    {
        return app(\App\Services\SeoService::class)->resolveImageUrl($this->og_image ?: $this->cover_image);
    }

    public function jsonLd(): array
    {
        $seo = app(\App\Services\SeoService::class);
        $url = $this->canonical_url ?: route('courses.show', $this);

        $offers = [];
        if ($this->isFree()) {
            $offers[] = [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'EUR',
                'availability' => 'https://schema.org/InStock',
                'url' => $url,
            ];
        } else {
            if ($this->price_cents > 0) {
                $offers[] = [
                    '@type' => 'Offer',
                    'price' => number_format($this->price_cents / 100, 2, '.', ''),
                    'priceCurrency' => 'EUR',
                    'availability' => 'https://schema.org/InStock',
                    'url' => $url,
                ];
            }
            if ($this->price_xaf > 0) {
                $offers[] = [
                    '@type' => 'Offer',
                    'price' => (string) $this->price_xaf,
                    'priceCurrency' => 'XAF',
                    'availability' => 'https://schema.org/InStock',
                    'url' => $url,
                ];
            }
        }

        $reviewsCount = $this->reviews()->count();
        $aggregateRating = null;
        if ($reviewsCount > 0) {
            $avgRating = round((float) $this->reviews()->avg('rating'), 1);
            if ($avgRating > 0) {
                $aggregateRating = [
                    '@type' => 'AggregateRating',
                    'ratingValue' => (string) $avgRating,
                    'reviewCount' => (string) $reviewsCount,
                ];
            }
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $this->title,
            'description' => $this->resolvedMetaDescription(),
            'image' => $this->ogImageUrl() ?: $seo->defaultOgImageUrl(),
            'url' => $url,
            'inLanguage' => 'fr-FR',
            'educationalLevel' => $this->level,
            'provider' => [
                '@id' => $seo->baseUrl().'/#person',
            ],
            'offers' => $offers,
            'hasCourseInstance' => [
                '@type' => 'CourseInstance',
                'courseMode' => 'online',
                'inLanguage' => 'fr-FR',
            ],
            'aggregateRating' => $aggregateRating,
        ]);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
