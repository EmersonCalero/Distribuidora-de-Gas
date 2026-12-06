<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Solo para quien NO ha iniciado sesión
Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
});

// Solo para quien SÍ inició sesión: todo el panel
Route::middleware('auth')->group(function () {
    // Cada rol aterriza en lo que le corresponde
    Route::get('/', fn () => redirect()->route(
        auth()->user()->can('gestionar-clientes') ? 'clientes.index' : 'stock.index'
    ));

    Route::livewire('/clientes', 'pages::clientes.listados')->middleware('can:gestionar-clientes')->name('clientes.index');
    Route::livewire('/usuarios', 'pages::usuarios.listados')->middleware('can:gestionar-usuarios')->name('usuarios.index');
    Route::livewire('/empleados', 'pages::empleados.listados')->middleware('can:gestionar-empleados')->name('empleados.index');
    Route::livewire('/balones', 'pages::balones.listados')->name('balones.index');
    Route::livewire('/almacenes', 'pages::almacenes.listados')->name('almacenes.index');
    Route::livewire('/proveedores', 'pages::proveedores.listados')->name('proveedores.index');
    Route::livewire('/vehiculos', 'pages::vehiculos.listados')->middleware('can:gestionar-vehiculos')->name('vehiculos.index');
    Route::livewire('/stock', 'pages::stock.listados')->name('stock.index');
    Route::livewire('/compras', 'pages::compras.listados')->name('compras.index');
    Route::livewire('/pedidos', 'pages::pedidos.listados')->middleware('can:gestionar-pedidos')->name('pedidos.index');
    Route::livewire('/rutas', 'pages::rutas.listados')->middleware('can:gestionar-rutas')->name('rutas.index');
    Route::livewire('/entregas', 'pages::entregas.listados')->name('entregas.index');

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
