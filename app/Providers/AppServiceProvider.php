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
        // Docentes e admins administram o próprio site. Conferido a cada acesso, e não só no login.
        Gate::define('configurar-site', fn (User $user) => User::autorizado($user->codpes));
    }
}
