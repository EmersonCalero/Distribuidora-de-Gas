<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Clientes')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('clientes-index')
@endsection

@section('formulario')
    @livewire('clientes-historial')
    @livewire('clientes-form')
@endsection