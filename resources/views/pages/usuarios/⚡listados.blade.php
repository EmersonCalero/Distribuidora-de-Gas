<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('usuarios-index')
@endsection

@canany(['usuarios.crear', 'usuarios.editar'])
@section('formulario')
    @livewire('usuarios-form')
@endsection
@endcanany
