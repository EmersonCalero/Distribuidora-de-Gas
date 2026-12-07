<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Almacenes')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('almacenes-index')
    @livewire('calles-zonas')
@endsection

@canany(['almacenes.crear', 'almacenes.editar'])
@section('formulario')
    @livewire('almacenes-form')
@endsection
@endcanany
