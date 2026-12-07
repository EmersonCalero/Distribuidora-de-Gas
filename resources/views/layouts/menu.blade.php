@php
    // Texto del enlace => [ruta, permiso para verlo]  (los permisos están en config/permisos.php)
    $enlaces = [
        'Pedidos'     => ['pedidos', 'pedidos.ver'],
        'Clientes'    => ['clientes', 'clientes.ver'],
        'Caja'        => ['caja', 'caja.ver'],
        'Rutas'       => ['rutas', 'rutas.ver'],
        'Entregas'    => ['entregas', 'entregas.ver'],
        'Stock'       => ['stock', 'stock.ver'],
        'Balones'     => ['balones', 'balones.ver'],
        'Compras'     => ['compras', 'compras.ver'],
        'Almacenes'   => ['almacenes', 'almacenes.ver'],
        'Proveedores' => ['proveedores', 'proveedores.ver'],
        'Motos'       => ['vehiculos', 'motos.ver'],
        'Empleados'   => ['empleados', 'empleados.ver'],
        'Usuarios'    => ['usuarios', 'usuarios.ver'],
    ];

    // Aviso en el menú del repartidor: pedidos nuevos de su sede
    $usuario = auth()->user();
    $sedeRepartidor = $usuario?->rol === 'repartidor' ? $usuario->empleado?->almacen_id : null;
    $avisos = $sedeRepartidor
        ? \App\Models\Pedido::where('almacen_id', $sedeRepartidor)->whereIn('estado', ['pendiente', 'confirmado'])->count()
        : 0;
@endphp
{{-- Menú en la barra superior; en el celular se desliza hacia los lados --}}
<nav class="-mx-1 flex gap-1 overflow-x-auto pb-1 md:flex-wrap md:justify-center md:overflow-visible">
    @foreach ($enlaces as $texto => [$ruta, $permiso])
        @if (Route::has($ruta . '.index') && ($permiso === null || auth()->user()?->can($permiso)))
            <a href="{{ route($ruta . '.index') }}"
               class="whitespace-nowrap border-b-2 px-3 py-2 text-[0.8rem] font-bold uppercase transition-colors {{ request()->routeIs($ruta . '.*') ? 'border-gas-rojo text-gas-rojo' : 'border-transparent text-gas-negro hover:text-gas-rojo' }}">
                {{ $texto }}
                @if ($ruta === 'rutas' && $avisos > 0)
                    <span class="ml-1 rounded-full bg-gas-rojo px-2 text-xs text-white">{{ $avisos }}</span>
                @endif
            </a>
        @endif
    @endforeach
</nav>
