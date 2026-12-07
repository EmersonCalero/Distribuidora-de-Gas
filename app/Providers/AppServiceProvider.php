<?php

namespace App\Providers;

use App\Models\RutaEntrega;
use App\Models\User;
use App\Support\Permisos;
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
        // Textos del sistema en español (paginación: "Mostrando 1 a 10 de 19 resultados")
        app()->setLocale('es');

        // Cada botón y cada página tiene su permiso en config/permisos.php
        foreach (Permisos::nombres() as $permiso) {
            Gate::define($permiso, fn (User $user) => Permisos::permite($user, $permiso));
        }

        // Rutas: además del permiso, el repartidor solo opera y sugiere en SUS rutas
        $esSuya = fn (User $user, RutaEntrega $ruta) => $user->empleado_id && $ruta->empleado_id === $user->empleado_id;

        Gate::define('operar-ruta', fn (User $user, RutaEntrega $ruta) => Permisos::permite($user, 'rutas.iniciar')
            && ($user->rol !== 'repartidor' || $esSuya($user, $ruta)));
        Gate::define('sugerir-ruta', fn (User $user, RutaEntrega $ruta) => Permisos::permite($user, 'rutas.sugerir')
            && ($user->rol !== 'repartidor' || $esSuya($user, $ruta)));
    }
}
