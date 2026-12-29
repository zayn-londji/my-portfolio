<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResumeSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'resume_id',
        'label',
        'template',
        'locale',
        'basics',
        'sections',
        'design',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'basics' => 'array',
            'sections' => 'array',
            'design' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function summaryLabel(): string
    {
        $sections = is_array($this->sections) ? $this->sections : [];
        $activeSections = count(array_filter($sections, fn ($s): bool => is_array($s) && (bool) ($s['enabled'] ?? true)));
        $experienceCount = 0;

        foreach ($sections as $section) {
            if (is_array($section) && ($section['type'] ?? '') === 'experience') {
                $experienceCount += count((array) ($section['items'] ?? []));
            }
        }

        return "{$activeSections} sections · {$experienceCount} exp. · {$this->template}";
    }
}
