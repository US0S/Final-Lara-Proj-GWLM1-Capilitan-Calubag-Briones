<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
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
        Gate::define('isAdmin', fn (User $user): bool => $user->isAdmin());
        Gate::define('admin-only', fn (User $user): bool => $user->isAdmin());

        Paginator::defaultView('pagination.barangay');

        Vite::prefetch(concurrency: 3);
    }
}
