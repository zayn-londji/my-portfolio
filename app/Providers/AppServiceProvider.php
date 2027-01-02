<?php

namespace App\Providers;

use App\Models\Resume;
use App\Models\User;
use App\Policies\ResumePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::policy(Resume::class, ResumePolicy::class);

        Gate::define('publish-posts', fn (User $user): bool => $user->is_admin
            && $user->tokenCan('posts:publish'));

        Gate::define('api-posts-read', fn (User $user): bool => $user->is_admin
            && ($user->tokenCan('posts:publish')
                || $user->tokenCan('content:read')
                || $user->tokenCan('content:write')
                || $user->tokenCan('content:publish')));

        Gate::define('api-posts-write', fn (User $user): bool => $user->is_admin
            && ($user->tokenCan('posts:publish')
                || $user->tokenCan('content:write')
                || $user->tokenCan('content:publish')));

        Gate::define('api-posts-publish', fn (User $user): bool => $user->is_admin
            && ($user->tokenCan('posts:publish')
                || $user->tokenCan('content:publish')));

        Gate::define('api-posts-delete', fn (User $user): bool => $user->is_admin
            && ($user->tokenCan('posts:publish')
                || $user->tokenCan('content:delete')));

        Gate::define('api-content-read', fn (User $user): bool => $user->is_admin
            && ($user->tokenCan('content:read')
                || $user->tokenCan('content:write')
                || $user->tokenCan('content:publish')));

        Gate::define('api-content-write', fn (User $user): bool => $user->is_admin
            && ($user->tokenCan('content:write')
                || $user->tokenCan('content:publish')));

        Gate::define('api-content-publish', fn (User $user): bool => $user->is_admin
            && $user->tokenCan('content:publish'));

        Gate::define('api-content-delete', fn (User $user): bool => $user->is_admin
            && $user->tokenCan('content:delete'));

        Gate::define('api-media-read', fn (User $user): bool => $user->is_admin
            && ($user->tokenCan('content:read')
                || $user->tokenCan('media:upload')));

        Gate::define('api-media-upload', fn (User $user): bool => $user->is_admin
            && $user->tokenCan('media:upload'));

        Gate::define('api-media-delete', fn (User $user): bool => $user->is_admin
            && $user->tokenCan('content:delete'));
    }
}
