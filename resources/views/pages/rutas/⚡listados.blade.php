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
    @livewire('rutas-por-asignar')
    <div class="mt-4">
        @livewire('rutas-index')
    </div>
@endsection

@section('formulario')
    @livewire('rutas-form')
@endsection
