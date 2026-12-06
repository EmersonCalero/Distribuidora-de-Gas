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

        // Clientes, pedidos, rutas y registro de entregas: por ahora solo el administrador
        // (el almacenero solo ve las entregas; su función es el stock)
        Gate::define('gestionar-clientes', fn (User $user) => $user->rol === 'admin');
        Gate::define('gestionar-pedidos', fn (User $user) => $user->rol === 'admin');
        Gate::define('gestionar-rutas', fn (User $user) => $user->rol === 'admin');
        Gate::define('registrar-entregas', fn (User $user) => $user->rol === 'admin');

        // Proveedores: el almacenero solo ve la lista. Vehículos, empleados y usuarios: solo el administrador
        Gate::define('gestionar-proveedores', fn (User $user) => $user->rol === 'admin');
        Gate::define('gestionar-vehiculos', fn (User $user) => $user->rol === 'admin');
        Gate::define('gestionar-empleados', fn (User $user) => $user->rol === 'admin');
        Gate::define('gestionar-usuarios', fn (User $user) => $user->rol === 'admin');

        // Admin y almacenero pueden registrar compras y movimientos de stock

        Gate::define('registrar-movimiento', fn (User $user) => in_array($user->rol, ['admin', 'almacenero']));
    }
}
