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

    public static function defaultWelcomeMessage(?string $locale = 'fr'): string
    {
        if (strtolower((string) $locale) === 'en') {
            return 'Thank you for your interest. You can browse my full resume below, download the PDF in one click, or explore my recent projects directly on the website. Feel free to reach out if you would like to connect.';
        }

        return 'Merci pour votre intérêt. Vous pouvez consulter mon CV complet ci-dessous, le télécharger en PDF en un clic ou parcourir mes réalisations directement sur le site. N’hésitez pas à me contacter si vous souhaitez échanger.';
    }
}
