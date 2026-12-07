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
    Route::livewire('/clientes', 'pages::clientes.listados')->middleware('can:clientes.ver')->name('clientes.index');
    Route::livewire('/pedidos', 'pages::pedidos.listados')->middleware('can:pedidos.ver')->name('pedidos.index');
    Route::livewire('/caja', 'pages::caja.listados')->middleware('can:caja.ver')->name('caja.index');

    // Reparto
    Route::livewire('/rutas', 'pages::rutas.listados')->middleware('can:rutas.ver')->name('rutas.index');
    Route::livewire('/entregas', 'pages::entregas.listados')->middleware('can:entregas.ver')->name('entregas.index');

    // Inventario y almacén
    Route::livewire('/stock', 'pages::stock.listados')->middleware('can:stock.ver')->name('stock.index');
    Route::livewire('/balones', 'pages::balones.listados')->middleware('can:balones.ver')->name('balones.index');
    Route::livewire('/compras', 'pages::compras.listados')->middleware('can:compras.ver')->name('compras.index');
    Route::livewire('/almacenes', 'pages::almacenes.listados')->middleware('can:almacenes.ver')->name('almacenes.index');
    Route::livewire('/proveedores', 'pages::proveedores.listados')->middleware('can:proveedores.ver')->name('proveedores.index');

    // Administración
    Route::livewire('/vehiculos', 'pages::vehiculos.listados')->middleware('can:motos.ver')->name('vehiculos.index');
    Route::livewire('/empleados', 'pages::empleados.listados')->middleware('can:empleados.ver')->name('empleados.index');
    Route::livewire('/usuarios', 'pages::usuarios.listados')->middleware('can:usuarios.ver')->name('usuarios.index');

    // Boleta o factura del pedido (representación simulada para imprimir)
    Route::get('/comprobantes/{pedido}', function (Pedido $pedido) {
        return view('comprobante', ['pedido' => $pedido->load(['cliente.usuario', 'balon', 'pagos'])]);
    })->middleware('can:caja.ver')->name('comprobantes.show');

    // Captura del Yape/Plin: no es pública, solo la ve caja o quien la subió
    Route::get('/capturas/{pago}', function (Pago $pago) {
        abort_unless(Gate::allows('caja.verificar') || $pago->user_id === auth()->id(), 403);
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
