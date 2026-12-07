<?php

use App\Models\Pago;
use App\Models\Pedido;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Solo para quien NO ha iniciado sesión
Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
});

// Solo para quien SÍ inició sesión: todo el panel
Route::middleware('auth')->group(function () {
    // Cada rol aterriza en lo que le corresponde
    Route::get('/', fn () => redirect()->route(auth()->user()->rutaInicio()));

    // Atención al cliente y caja
    Route::livewire('/clientes', 'pages::clientes.listados')->middleware('can:gestionar-clientes')->name('clientes.index');
    Route::livewire('/pedidos', 'pages::pedidos.listados')->middleware('can:gestionar-pedidos')->name('pedidos.index');
    Route::livewire('/caja', 'pages::caja.listados')->middleware('can:gestionar-caja')->name('caja.index');

    // Reparto
    Route::livewire('/rutas', 'pages::rutas.listados')->middleware('can:ver-rutas')->name('rutas.index');
    Route::livewire('/entregas', 'pages::entregas.listados')->name('entregas.index');

    // Inventario y almacén
    Route::livewire('/stock', 'pages::stock.listados')->middleware('can:ver-inventario')->name('stock.index');
    Route::livewire('/balones', 'pages::balones.listados')->middleware('can:ver-inventario')->name('balones.index');
    Route::livewire('/compras', 'pages::compras.listados')->middleware('can:area-almacen')->name('compras.index');
    Route::livewire('/almacenes', 'pages::almacenes.listados')->middleware('can:area-almacen')->name('almacenes.index');
    Route::livewire('/proveedores', 'pages::proveedores.listados')->middleware('can:area-almacen')->name('proveedores.index');

    // Administración
    Route::livewire('/vehiculos', 'pages::vehiculos.listados')->middleware('can:gestionar-vehiculos')->name('vehiculos.index');
    Route::livewire('/empleados', 'pages::empleados.listados')->middleware('can:gestionar-empleados')->name('empleados.index');
    Route::livewire('/usuarios', 'pages::usuarios.listados')->middleware('can:gestionar-usuarios')->name('usuarios.index');

    // Boleta o factura del pedido (representación simulada para imprimir)
    Route::get('/comprobantes/{pedido}', function (Pedido $pedido) {
        return view('comprobante', ['pedido' => $pedido->load(['cliente.usuario', 'balon', 'pagos'])]);
    })->middleware('can:gestionar-caja')->name('comprobantes.show');

    // Captura del Yape/Plin: no es pública, solo la ve caja o quien la subió
    Route::get('/capturas/{pago}', function (Pago $pago) {
        abort_unless(Gate::allows('gestionar-caja') || $pago->user_id === auth()->id(), 403);
        abort_unless($pago->captura && Storage::disk('local')->exists($pago->captura), 404);

        return Storage::disk('local')->response($pago->captura);
    })->name('capturas.show');

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
