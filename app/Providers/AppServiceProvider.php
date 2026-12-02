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
        // Solo el administrador gestiona el catálogo de balones
        Gate::define('es-admin', fn (User $user) => $user->rol === 'admin');

        // Admin y almacenero pueden registrar compras y movimientos de stock
        Gate::define('registrar-movimiento', fn (User $user) => in_array($user->rol, ['admin', 'almacenero']));
    }
}
