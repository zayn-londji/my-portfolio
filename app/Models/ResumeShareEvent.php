<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResumeShareEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'share_link_id',
        'resume_id',
        'visitor_key',
        'event_type',
        'path',
        'page_title',
        'referrer',
        'device_type',
        'browser',
        'meta',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function shareLink(): BelongsTo
    {
        return $this->belongsTo(ResumeShareLink::class, 'share_link_id');
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function eventLabel(): string
    {
        return match ($this->event_type) {
            'cv_opened' => 'CV consulté',
            'pdf_downloaded' => 'PDF téléchargé',
            'pack_downloaded' => 'Pack CV + Lettre téléchargé',
            'letter_downloaded' => 'Lettre téléchargée',
            'page_visited' => 'Page visitée',
            'cta_clicked' => 'Lien portfolio cliqué',
            'contact_submitted' => 'Message contact envoyé',
            default => ucfirst(str_replace('_', ' ', (string) $this->event_type)),
        };
    }

    public function badgeClass(): string
    {
        return match ($this->event_type) {
            'cv_opened' => 'bg-blue-100 text-blue-800',
            'pdf_downloaded', 'pack_downloaded', 'letter_downloaded' => 'bg-emerald-100 text-emerald-800',
            'cta_clicked' => 'bg-indigo-100 text-indigo-800',
            'contact_submitted' => 'bg-amber-100 text-amber-900',
            default => 'bg-slate-100 text-slate-700',
        };
    }
}
