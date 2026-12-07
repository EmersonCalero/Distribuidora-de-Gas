<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Rutas')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    {{-- El repartidor ve al instante los pedidos nuevos de su sede --}}
    @if (auth()->user()->rol === 'repartidor')
        @livewire('avisos-sede')
    @endif
    @can('gestionar-rutas')
        @livewire('rutas-por-asignar')
    @endcan
    <div class="mt-4">
        @livewire('rutas-index')
    </div>
@endsection

@can('gestionar-rutas')
@section('formulario')
    @livewire('rutas-form')
@endsection
@endcan
