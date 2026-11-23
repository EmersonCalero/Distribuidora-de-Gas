<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Entregas')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('entregas-index')
@endsection

@section('formulario')
    @livewire('entregas-form')
@endsection
