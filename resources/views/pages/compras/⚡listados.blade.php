<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Compras')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('compras-index')
@endsection

@can('compras.registrar')
@section('formulario')
    @livewire('compras-form')
@endsection
@endcan
