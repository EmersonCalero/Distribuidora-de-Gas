<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Solo para quien NO ha iniciado sesión
Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
});

// Solo para quien SÍ inició sesión: todo el panel
Route::middleware('auth')->group(function () {
    Route::redirect('/', '/clientes');

    Route::livewire('/clientes', 'pages::clientes.listados')->name('clientes.index');
    Route::livewire('/usuarios', 'pages::usuarios.listados')->name('usuarios.index');
    Route::livewire('/empleados', 'pages::empleados.listados')->name('empleados.index');
    Route::livewire('/balones', 'pages::balones.listados')->name('balones.index');
    Route::livewire('/almacenes', 'pages::almacenes.listados')->name('almacenes.index');
    Route::livewire('/proveedores', 'pages::proveedores.listados')->name('proveedores.index');
    Route::livewire('/vehiculos', 'pages::vehiculos.listados')->name('vehiculos.index');
    Route::livewire('/stock', 'pages::stock.listados')->name('stock.index');
    Route::livewire('/compras', 'pages::compras.listados')->name('compras.index');
    Route::livewire('/pedidos', 'pages::pedidos.listados')->name('pedidos.index');
    Route::livewire('/rutas', 'pages::rutas.listados')->name('rutas.index');
    Route::livewire('/entregas', 'pages::entregas.listados')->name('entregas.index');

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
