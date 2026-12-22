<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('access-module', function (User $user, string $module): bool {
            return $user->is_active && $user->canAccessModule($module);
        });

        Gate::define('manage-module', function (User $user, string $module): bool {
            return $user->is_active && $user->isAdmin() && $user->canAccessModule($module);
        });
    }
}
