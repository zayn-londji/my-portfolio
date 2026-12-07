<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CourseLesson extends Model
{
    protected $fillable = [
        'course_id',
        'module_title',
        'title',
        'slug',
        'video_url',
        'content_markdown',
        'resources',
        'duration_minutes',
        'is_free_preview',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'resources' => 'array',
            'duration_minutes' => 'integer',
            'is_free_preview' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CourseLesson $lesson): void {
            if (blank($lesson->slug)) {
                $lesson->slug = Str::slug($lesson->title).'-'.Str::lower(Str::random(4));
            }
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function renderedHtml(): string
    {
        return Str::markdown($this->content_markdown ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
