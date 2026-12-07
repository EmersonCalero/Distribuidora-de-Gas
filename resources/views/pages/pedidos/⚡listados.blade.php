<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Pedidos')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('pedidos-index')
@endsection

@section('formulario')
    {{-- El panel de confirmar va arriba para que se vea al pulsar Confirmar --}}
    @livewire('pedidos-confirmar')
    @canany(['pedidos.crear', 'pedidos.editar'])
        @livewire('pedidos-form')
    @endcanany
@endsection
