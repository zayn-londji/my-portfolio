<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Course extends Model
{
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

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
