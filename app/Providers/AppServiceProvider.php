<?php

namespace App\Providers;

use App\Listeners\LogFailedLogin;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Event;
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
        Event::listen(Failed::class, LogFailedLogin::class);

        Gate::define('isAdmin', fn (User $user): bool => $user->isAdmin());
        Gate::define('admin-only', fn (User $user): bool => $user->isAdmin());

        Vite::prefetch(concurrency: 3);
    }
}
