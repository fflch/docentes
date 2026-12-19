<?php

namespace App\Providers;

use App\Models\Docente;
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
        // Só docentes (não desativados) têm e administram site; o admin entra para administrar, sem página própria.
        // Conferido a cada acesso, e não só no login.
        Gate::define('configurar-site', fn (User $user) => Docente::visiveis()->where('codpes', $user->codpes)->exists());
    }
}
