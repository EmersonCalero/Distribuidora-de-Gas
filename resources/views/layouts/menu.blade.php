@php
    // Texto del enlace => [ruta, permiso necesario para verlo (null = todos)]
    $enlaces = [
        'Pedidos'     => ['pedidos', 'gestionar-pedidos'],
        'Clientes'    => ['clientes', 'gestionar-clientes'],
        'Caja'        => ['caja', 'gestionar-caja'],
        'Rutas'       => ['rutas', 'ver-rutas'],
        'Entregas'    => ['entregas', null],
        'Stock'       => ['stock', 'ver-inventario'],
        'Balones'     => ['balones', 'ver-inventario'],
        'Compras'     => ['compras', 'area-almacen'],
        'Almacenes'   => ['almacenes', 'area-almacen'],
        'Proveedores' => ['proveedores', 'area-almacen'],
        'Motos'       => ['vehiculos', 'gestionar-vehiculos'],
        'Empleados'   => ['empleados', 'gestionar-empleados'],
        'Usuarios'    => ['usuarios', 'gestionar-usuarios'],
    ];

    // Aviso en el menú del repartidor: pedidos nuevos de su sede
    $usuario = auth()->user();
    $sedeRepartidor = $usuario?->rol === 'repartidor' ? $usuario->empleado?->almacen_id : null;
    $avisos = $sedeRepartidor
        ? \App\Models\Pedido::where('almacen_id', $sedeRepartidor)->whereIn('estado', ['pendiente', 'confirmado'])->count()
        : 0;
@endphp
{{-- En el celular el menú es una barra horizontal que se desliza --}}
<nav class="flex gap-2 overflow-x-auto pb-1 md:flex-col md:overflow-visible md:pb-0 md:pr-4">
    @foreach ($enlaces as $texto => [$ruta, $permiso])
        @if (Route::has($ruta . '.index') && ($permiso === null || auth()->user()?->can($permiso)))
            <a href="{{ route($ruta . '.index') }}"
               class="whitespace-nowrap rounded px-3 py-2 {{ request()->routeIs($ruta . '.*') ? 'bg-blue-600 text-white' : 'bg-white hover:bg-gray-200' }}">
                {{ $texto }}
                @if ($ruta === 'rutas' && $avisos > 0)
                    <span class="ml-1 rounded-full bg-red-600 px-2 text-xs text-white">{{ $avisos }}</span>
                @endif
            </a>
        @endif
    @endforeach
</nav>
