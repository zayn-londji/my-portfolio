<?php

namespace App\Models;

use App\Notifications\ResetMemberPassword;
use App\Notifications\VerifyMemberEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'google_id', 'avatar_url', 'google_linked_at', 'password', 'is_admin', 'cv_studio_enabled', 'cv_studio_max_resumes', 'cv_studio_expires_at', 'role', 'phone', 'country'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_admin;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'google_linked_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'cv_studio_enabled' => 'boolean',
            'cv_studio_max_resumes' => 'integer',
            'cv_studio_expires_at' => 'datetime',
        ];
    }

    public function hasPassword(): bool
    {
        return filled($this->getAuthPassword());
    }

    public function hasGoogleLinked(): bool
    {
        return filled($this->google_id);
    }

    public function canDisconnectGoogle(): bool
    {
        return $this->hasGoogleLinked() && $this->hasPassword();
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyMemberEmail());
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetMemberPassword($token));
    }

    public function accesses(): HasMany
    {
        return $this->hasMany(UserAccess::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function resumes(): HasMany
    {
        return $this->hasMany(Resume::class);
    }

    public function canUseCvStudio(): bool
    {
        if ($this->is_admin) {
            return true;
        }

        if (! $this->cv_studio_enabled) {
            return false;
        }

        if ($this->cv_studio_expires_at !== null && $this->cv_studio_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function hasUnlimitedResumes(): bool
    {
        return $this->is_admin || $this->cv_studio_max_resumes === null;
    }

    public function remainingCvSlots(): ?int
    {
        if ($this->hasUnlimitedResumes()) {
            return null;
        }

        return max(0, (int) $this->cv_studio_max_resumes - $this->resumes()->count());
    }

    public function canCreateMoreResumes(): bool
    {
        if (! $this->canUseCvStudio()) {
            return false;
        }

        return $this->hasUnlimitedResumes() || ($this->remainingCvSlots() ?? 0) > 0;
    }

    public function hasAccessTo(string $type, int $id): bool
    {
        if ($this->is_admin) {
            return true;
        }

        return $this->accesses()
            ->where('accessable_type', $type)
            ->where('accessable_id', $id)
            ->exists();
    }
}
