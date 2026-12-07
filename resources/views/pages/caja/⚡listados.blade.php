<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Caja')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('caja-index')
@endsection

@section('formulario')
    @livewire('caja-form')
@endsection
