{{-- Página 403: el usuario inició sesión pero su rol no tiene permiso (Gates en config/permisos.php) --}}
@extends('layouts.app')

@section('titulo', 'Acceso denegado')

@section('menu')
    @auth
        @include('layouts.menu')
    @endauth
@endsection

@section('contenido')
    <div class="mx-auto max-w-lg rounded-xl bg-white p-6 text-center">
        <p class="text-5xl font-extrabold text-gas-rojo">403</p>
        <h2 class="mt-2 text-lg font-bold">No tienes permiso para entrar aquí</h2>
        <p class="mt-2 text-sm text-gray-600">
            Tu cuenta{{ auth()->check() ? ' (' . (['admin' => 'Administrador', 'almacenero' => 'Almacenero', 'vendedora' => 'Recepcionista', 'repartidor' => 'Repartidor'][auth()->user()->rol] ?? auth()->user()->rol) . ')' : '' }}
            no tiene acceso a esta página o a esta acción. Si crees que es un error, pídele al administrador que te dé el permiso.
        </p>
        <a href="{{ url('/') }}" class="mt-4 inline-block rounded bg-blue-600 px-4 py-2 text-white">Volver a mi inicio</a>
    </div>
@endsection
