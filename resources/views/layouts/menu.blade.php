@php
    $enlaces = [
        'Clientes'    => 'clientes',
        'Pedidos'     => 'pedidos',
        'Rutas'       => 'rutas',
        'Entregas'    => 'entregas',
        'Stock'       => 'stock',
        'Compras'     => 'compras',
        'Balones'     => 'balones',
        'Almacenes'   => 'almacenes',
        'Proveedores' => 'proveedores',
        'Vehículos'   => 'vehiculos',
        'Empleados'   => 'empleados',
        'Usuarios'    => 'usuarios',
    ];
    // Enlaces que exigen un permiso concreto
    $permisos = [
        'clientes' => 'gestionar-clientes',
        'pedidos'  => 'gestionar-pedidos',
        'rutas'    => 'gestionar-rutas',
        'vehiculos' => 'gestionar-vehiculos',
        'empleados' => 'gestionar-empleados',
        'usuarios'  => 'gestionar-usuarios',
    ];
@endphp
<nav class="flex flex-col gap-2 pr-4">
    @foreach ($enlaces as $texto => $ruta)
        @if (Route::has($ruta . '.index') && (! isset($permisos[$ruta]) || auth()->user()?->can($permisos[$ruta])))
            <a href="{{ route($ruta . '.index') }}"
               class="rounded px-3 py-2 {{ request()->routeIs($ruta . '.*') ? 'bg-blue-600 text-white' : 'bg-white hover:bg-gray-200' }}">
                {{ $texto }}
            </a>
        @endif
    @endforeach
</nav>