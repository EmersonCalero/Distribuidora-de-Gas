<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Motos de reparto')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('vehiculos-index')
@endsection

@canany(['motos.crear', 'motos.editar'])
@section('formulario')
    @livewire('vehiculos-form')
@endsection
@endcanany
