<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CaseStudy extends Model
{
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
    ];

    protected function casts(): array
    {
        return [
            'deliverables' => 'array',
            'metrics' => 'array',
            'is_featured' => 'boolean',
            'is_hero_featured' => 'boolean',
            'show_on_home' => 'boolean',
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

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
