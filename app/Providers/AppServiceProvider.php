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
    }
}
