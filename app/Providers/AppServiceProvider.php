<?php

namespace App\Providers;

use App\Models\RutaEntrega;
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
        $es = fn (User $user, array $roles) => in_array($user->rol, $roles);

        // Catálogo de balones (crear, editar, eliminar): solo el administrador
        Gate::define('es-admin', fn (User $user) => $user->rol === 'admin');

        // Atención al cliente: la vendedora/recepcionista toma pedidos y registra clientes nuevos
        Gate::define('gestionar-clientes', fn (User $user) => $es($user, ['admin', 'vendedora']));
        Gate::define('gestionar-pedidos', fn (User $user) => $es($user, ['admin', 'vendedora']));

        // Caja: cobros, pagos a cuenta, verificación de Yape y comprobantes
        Gate::define('gestionar-caja', fn (User $user) => $es($user, ['admin', 'vendedora']));

        // Rutas: la vendedora asigna pedidos y planifica; el repartidor ve solo las suyas
        Gate::define('gestionar-rutas', fn (User $user) => $es($user, ['admin', 'vendedora']));
        Gate::define('ver-rutas', fn (User $user) => $es($user, ['admin', 'vendedora', 'repartidor']));
        Gate::define('operar-ruta', fn (User $user, RutaEntrega $ruta) => $es($user, ['admin', 'vendedora'])
            || ($user->rol === 'repartidor' && $user->empleado_id && $ruta->empleado_id === $user->empleado_id));
        Gate::define('sugerir-ruta', fn (User $user, RutaEntrega $ruta) => $user->rol === 'repartidor'
            && $user->empleado_id && $ruta->empleado_id === $user->empleado_id);

        // Entregas: las registra quien está en el reparto (o la oficina); el almacenero solo las ve
        Gate::define('registrar-entregas', fn (User $user) => $es($user, ['admin', 'vendedora', 'repartidor']));

        // Inventario: la vendedora consulta stock y balones para saber qué hay disponible
        Gate::define('ver-inventario', fn (User $user) => $es($user, ['admin', 'almacenero', 'vendedora']));

        // Área de almacén: compras, almacenes y proveedores
        Gate::define('area-almacen', fn (User $user) => $es($user, ['admin', 'almacenero']));
        Gate::define('registrar-movimiento', fn (User $user) => $es($user, ['admin', 'almacenero']));

        // Proveedores: el almacenero solo ve la lista. Vehículos, empleados y usuarios: solo el administrador
        Gate::define('gestionar-proveedores', fn (User $user) => $user->rol === 'admin');
        Gate::define('gestionar-vehiculos', fn (User $user) => $user->rol === 'admin');
        Gate::define('gestionar-empleados', fn (User $user) => $user->rol === 'admin');
        Gate::define('gestionar-usuarios', fn (User $user) => $user->rol === 'admin');
    }
}
