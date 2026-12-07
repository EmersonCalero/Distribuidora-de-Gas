<?php

/*
|--------------------------------------------------------------------------
| PERMISOS: quién puede ver cada página y usar cada botón
|--------------------------------------------------------------------------
|
| Cada línea es UN botón o UNA acción, independiente de las demás.
| En la lista puedes poner:
|
|   - Un rol:            'admin', 'vendedora' (recepcionista), 'repartidor', 'almacenero'
|   - Una persona:       'recepcionista1', 'repartidor3'...  (están definidas abajo, en 'personas')
|                        o directamente su correo de acceso: 'rosmery@recepcion.distribuidora.pe'
|   - Todos:             'todos'
|   - Quitar a alguien:  '!recepcionista2'  (el "!" delante la saca aunque su rol esté en la lista)
|
| Ejemplos:
|   'clientes.eliminar' => ['admin', 'recepcionista1'],          // solo Emerson y Rosmery pueden eliminar
|   'clientes.editar'   => ['admin', 'vendedora', '!recepcionista2'], // todas las recepcionistas menos Milagros
|
| Después de cambiar algo aquí, ejecuta:  php artisan config:clear
|
| El botón desaparece de la pantalla Y además el sistema rechaza la acción
| aunque alguien intente hacerla por otro lado.
*/

return [

    /*
    | Atajos para nombrar a cada persona (se usan en las listas de abajo).
    | Si cambias el correo de alguien, cámbialo solo aquí.
    */
    'personas' => [
        'dueno'          => 'emerson@admin.distribuidora.pe',
        'almacenero1'    => 'jefferson@almacen.distribuidora.pe',
        'recepcionista1' => 'rosmery@recepcion.distribuidora.pe',   // Almacén N°1
        'recepcionista2' => 'milagros@recepcion.distribuidora.pe',  // Almacén N°2
        'repartidor1'    => 'aurelio@repartidor.distribuidora.pe',  // Almacén N°1
        'repartidor2'    => 'edwin@repartidor.distribuidora.pe',    // Almacén N°1
        'repartidor3'    => 'wilber@repartidor.distribuidora.pe',   // Almacén N°2
        'repartidor4'    => 'ronald@repartidor.distribuidora.pe',   // Almacén N°2
    ],

    'permisos' => [

        // ===== PEDIDOS =====
        'pedidos.ver'        => ['admin', 'vendedora'],   // entrar a la página Pedidos
        'pedidos.crear'      => ['admin', 'vendedora'],   // formulario "Nuevo pedido"
        'pedidos.editar'     => ['admin', 'vendedora'],   // botón Editar
        'pedidos.confirmar'  => ['admin', 'vendedora'],   // botón Confirmar
        'pedidos.cancelar'   => ['admin', 'vendedora'],   // botón Cancelar pedido

        // ===== CLIENTES =====
        'clientes.ver'       => ['admin', 'vendedora'],   // entrar a la página Clientes
        'clientes.crear'     => ['admin', 'vendedora'],   // formulario "Nuevo cliente", registro rápido y + Casa / + Negocio
        'clientes.editar'    => ['admin', 'vendedora'],   // botón Editar
        'clientes.eliminar'  => ['admin', 'vendedora'],   // botón Eliminar
        'clientes.historial' => ['admin', 'vendedora'],   // botón Historial

        // ===== CAJA =====
        'caja.ver'           => ['admin', 'vendedora'],   // entrar a la página Caja
        'caja.cobrar'        => ['admin', 'vendedora'],   // botón Cobrar y "pagará después"
        'caja.verificar'     => ['admin', 'vendedora'],   // botones Verificar y Rechazar (Yape del repartidor)

        // ===== RUTAS =====
        'rutas.ver'          => ['admin', 'vendedora', 'repartidor'],  // el repartidor solo ve las suyas
        'rutas.asignar'      => ['admin', 'vendedora'],   // botones Asignar a ruta / Asignar todos
        'rutas.planificar'   => ['admin', 'vendedora'],   // botón Planificar (repartidor, moto y horario)
        'rutas.iniciar'      => ['admin', 'vendedora', 'repartidor'],  // botones Iniciar y Completar (el repartidor, solo en sus rutas)
        'rutas.sugerir'      => ['repartidor'],           // botón Sugerir recorrido (en sus rutas)

        // ===== ENTREGAS =====
        'entregas.ver'       => ['todos'],                // entrar a la página Entregas
        'entregas.registrar' => ['admin', 'vendedora', 'repartidor'],  // formulario "Registrar entrega"

        // ===== STOCK Y KARDEX =====
        'stock.ver'          => ['admin', 'almacenero', 'vendedora'],
        'stock.movimiento'   => ['admin', 'almacenero'],  // formulario de movimiento de stock

        // ===== BALONES (catálogo y precios) =====
        'balones.ver'        => ['admin', 'almacenero', 'vendedora'],
        'balones.crear'      => ['admin'],
        'balones.editar'     => ['admin'],
        'balones.eliminar'   => ['admin'],

        // ===== COMPRAS =====
        'compras.ver'        => ['admin', 'almacenero'],
        'compras.registrar'  => ['admin', 'almacenero'],  // formulario "Nueva compra"

        // ===== ALMACENES =====
        'almacenes.ver'      => ['admin', 'almacenero'],
        'almacenes.crear'    => ['admin', 'almacenero'],
        'almacenes.editar'   => ['admin', 'almacenero'],
        'almacenes.eliminar' => ['admin', 'almacenero'],

        // ===== CALLES Y ZONAS (dentro de Almacenes) =====
        'calles.agregar'     => ['admin'],                // agregar calle / cambiar su zona
        'calles.eliminar'    => ['admin'],

        // ===== PROVEEDORES =====
        'proveedores.ver'      => ['admin', 'almacenero'],
        'proveedores.crear'    => ['admin'],
        'proveedores.editar'   => ['admin'],
        'proveedores.eliminar' => ['admin'],

        // ===== MOTOS =====
        'motos.ver'          => ['admin'],
        'motos.crear'        => ['admin'],
        'motos.editar'       => ['admin'],
        'motos.eliminar'     => ['admin'],

        // ===== EMPLEADOS =====
        'empleados.ver'      => ['admin'],
        'empleados.crear'    => ['admin'],
        'empleados.editar'   => ['admin'],
        'empleados.eliminar' => ['admin'],

        // ===== USUARIOS (datos personales) =====
        'usuarios.ver'       => ['admin'],
        'usuarios.crear'     => ['admin'],
        'usuarios.editar'    => ['admin'],
        'usuarios.eliminar'  => ['admin'],
    ],
];
