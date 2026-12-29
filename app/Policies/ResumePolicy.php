<?php

namespace App\Policies;

use App\Models\Resume;
use App\Models\User;

class ResumePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canUseCvStudio();
    }

    public function create(User $user): bool
    {
        return $user->canCreateMoreResumes();
    }

    public function view(User $user, Resume $resume): bool
    {
        return $this->ownsOrAdmin($user, $resume);
    }

    public function update(User $user, Resume $resume): bool
    {
        return $this->ownsOrAdmin($user, $resume);
    }

    public function delete(User $user, Resume $resume): bool
    {
        return $this->ownsOrAdmin($user, $resume);
    }

    public function export(User $user, Resume $resume): bool
    {
        return $this->ownsOrAdmin($user, $resume);
    }

    public function duplicate(User $user, Resume $resume): bool
    {
        return $this->ownsOrAdmin($user, $resume);
    }

    private function ownsOrAdmin(User $user, Resume $resume): bool
    {
        if ($user->is_admin) {
            return true;
        }

        return $user->canUseCvStudio() && (int) $resume->user_id === (int) $user->id;
    }
}
