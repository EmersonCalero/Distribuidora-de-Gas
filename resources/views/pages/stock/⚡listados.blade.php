<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Stock')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('stock-index')
    <div class="mt-8">@livewire('stock-kardex')</div>
@endsection

@can('registrar-movimiento')
@section('formulario')
    @livewire('stock-form')
@endsection
@endcan
