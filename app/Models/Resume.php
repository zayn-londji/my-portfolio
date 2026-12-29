<?php

namespace App\Models;

use App\Services\Cv\CvSchemaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Resume extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'user_id',
        'title',
        'locale',
        'template',
        'is_master',
        'photo_path',
        'basics',
        'sections',
        'design',
        'ats_target_job',
        'share_enabled',
        'share_allow_download',
        'share_token',
        'share_password_hash',
        'share_expires_at',
        'share_views_count',
        'share_downloads_count',
        'last_exported_at',
    ];

    protected function casts(): array
    {
        return [
            'is_master' => 'boolean',
            'basics' => 'array',
            'sections' => 'array',
            'design' => 'array',
            'share_enabled' => 'boolean',
            'share_allow_download' => 'boolean',
            'share_expires_at' => 'datetime',
            'share_views_count' => 'integer',
            'share_downloads_count' => 'integer',
            'last_exported_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $resume): void {
            if (blank($resume->uuid)) {
                $resume->uuid = Str::uuid()->toString();
            }
        });

        static::forceDeleted(function (self $resume): void {
            $resume->deletePhotoFile();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(ResumeSnapshot::class)->latest('created_at')->latest('id');
    }

    public function coverLetters(): HasMany
    {
        return $this->hasMany(ResumeCoverLetter::class)->latest('updated_at');
    }

    public function shareLinks(): HasMany
    {
        return $this->hasMany(ResumeShareLink::class)->latest('created_at')->latest('id');
    }

    public function shareEvents(): HasMany
    {
        return $this->hasMany(ResumeShareEvent::class)->latest('created_at')->latest('id');
    }

    public function createSnapshot(string $label): ResumeSnapshot
    {
        return $this->snapshots()->create([
            'label' => Str::limit(trim($label) !== '' ? trim($label) : 'Version sauvegardée', 140, ''),
            'template' => $this->template,
            'locale' => $this->locale,
            'basics' => $this->resolvedBasics(),
            'sections' => $this->resolvedSections(),
            'design' => $this->resolvedDesign(),
            'created_at' => now(),
        ]);
    }

    public function restoreSnapshot(ResumeSnapshot $snapshot, bool $backupCurrent = true): void
    {
        if ($backupCurrent) {
            $this->createSnapshot('Avant restauration — '.now()->format('d/m H:i'));
        }

        $schema = app(CvSchemaService::class);
        $locale = array_key_exists($snapshot->locale, $schema->locales()) ? $snapshot->locale : 'fr';
        $template = $schema->templateExists($snapshot->template) ? $snapshot->template : 'timeline-ribbon';

        $this->update([
            'template' => $template,
            'locale' => $locale,
            'basics' => $schema->normalizeBasics((array) ($snapshot->basics ?? [])),
            'sections' => $schema->normalizeSections((array) ($snapshot->sections ?? []), $locale),
            'design' => $schema->normalizeDesign((array) ($snapshot->design ?? []), $template),
        ]);
    }

    public function isShareAccessible(): bool
    {
        if (! $this->share_enabled || blank($this->share_token)) {
            return false;
        }

        if ($this->share_expires_at !== null && $this->share_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function resolvedBasics(): array
    {
        return app(CvSchemaService::class)->normalizeBasics((array) ($this->basics ?? []));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function resolvedSections(): array
    {
        return app(CvSchemaService::class)->normalizeSections((array) ($this->sections ?? []), $this->locale ?: 'fr');
    }

    /**
     * @return array<string, mixed>
     */
    public function resolvedDesign(): array
    {
        return app(CvSchemaService::class)->normalizeDesign((array) ($this->design ?? []), $this->template ?: 'executive');
    }

    public function hasValidPhotoPath(): bool
    {
        $path = $this->photo_path;

        return is_string($path)
            && $path !== ''
            && str_starts_with($path, 'cv-photos/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\');
    }

    public function photoDataUri(): ?string
    {
        if (! $this->hasValidPhotoPath()) {
            return null;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($this->photo_path)) {
            return null;
        }

        $contents = $disk->get($this->photo_path);
        if ($contents === null || $contents === '') {
            return null;
        }

        $mime = $disk->mimeType($this->photo_path) ?: 'image/jpeg';
        if (! str_starts_with($mime, 'image/')) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    public function deletePhotoFile(): void
    {
        if ($this->hasValidPhotoPath()) {
            Storage::disk('local')->delete($this->photo_path);
        }
    }

    public function duplicateFor(User $user, ?string $newTitle = null): self
    {
        $copyPhotoPath = null;
        if ($this->hasValidPhotoPath() && Storage::disk('local')->exists($this->photo_path)) {
            $ext = pathinfo($this->photo_path, PATHINFO_EXTENSION) ?: 'jpg';
            $target = 'cv-photos/'.$user->id.'/'.Str::uuid()->toString().'.'.$ext;
            Storage::disk('local')->copy($this->photo_path, $target);
            $copyPhotoPath = $target;
        }

        return self::create([
            'user_id' => $user->id,
            'title' => $newTitle ?: ($this->title.' (copie)'),
            'locale' => $this->locale,
            'template' => $this->template,
            'is_master' => false,
            'photo_path' => $copyPhotoPath,
            'basics' => $this->resolvedBasics(),
            'sections' => $this->resolvedSections(),
            'design' => $this->resolvedDesign(),
            'share_enabled' => false,
            'share_token' => null,
            'share_password_hash' => null,
            'share_expires_at' => null,
            'share_views_count' => 0,
            'share_downloads_count' => 0,
        ]);
    }
}
