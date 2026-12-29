<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ResumeShareLink extends Model
{
    protected $fillable = [
        'resume_id',
        'user_id',
        'token',
        'label',
        'recipient_name',
        'recipient_company',
        'recipient_email',
        'welcome_note',
        'allow_download',
        'include_cover_letter',
        'show_portfolio_bridge',
        'notify_on_open',
        'password_hash',
        'is_active',
        'expires_at',
        'views_count',
        'downloads_count',
        'site_visits_count',
        'first_opened_at',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'allow_download' => 'boolean',
            'include_cover_letter' => 'boolean',
            'show_portfolio_bridge' => 'boolean',
            'notify_on_open' => 'boolean',
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'views_count' => 'integer',
            'downloads_count' => 'integer',
            'site_visits_count' => 'integer',
            'first_opened_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $link): void {
            if (blank($link->token)) {
                $link->token = Str::random(32);
            }
        });
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ResumeShareEvent::class, 'share_link_id')
            ->latest('created_at')
            ->latest('id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isAccessible(): bool
    {
        return $this->is_active && ! $this->isExpired() && filled($this->token);
    }

    public function requiresPassword(): bool
    {
        return filled($this->password_hash);
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return 'Révoqué';
        }

        if ($this->isExpired()) {
            return 'Expiré';
        }

        return 'Actif';
    }

    public function publicUrl(): string
    {
        return route('cv.share.show', ['token' => $this->token]);
    }
}
