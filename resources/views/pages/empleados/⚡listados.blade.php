<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Empleados')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('empleados-index')
@endsection

@canany(['empleados.crear', 'empleados.editar'])
@section('formulario')
    @livewire('empleados-form')
@endsection
@endcanany
