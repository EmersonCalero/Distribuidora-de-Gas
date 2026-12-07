<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Proveedores')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('proveedores-index')
@endsection

@canany(['proveedores.crear', 'proveedores.editar'])
@section('formulario')
    @livewire('proveedores-form')
@endsection
@endcanany
