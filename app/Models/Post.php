<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Post extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'excerpt',
        'content_markdown',
        'category',
        'tags',
        'cover_image',
        'cover_image_alt',
        'reading_time_minutes',
        'is_premium',
        'is_featured',
        'preview_paragraphs',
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

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function renderedHtml(): string
    {
        return Str::markdown($this->content_markdown ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function previewHtml(): string
    {
        $paragraphs = preg_split("/\R{2,}/", trim($this->content_markdown ?? ''));
        $limit = max(1, (int) ($this->preview_paragraphs ?: 2));
        $preview = implode("\n\n", array_slice($paragraphs ?: [], 0, $limit));

        return Str::markdown($preview, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function coverImageUrl(): ?string
    {
        if (blank($this->cover_image)) {
            return null;
        }

        if (str_starts_with($this->cover_image, 'http://') || str_starts_with($this->cover_image, 'https://') || str_starts_with($this->cover_image, '/')) {
            return $this->cover_image;
        }

        return asset('storage/'.$this->cover_image);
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

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
