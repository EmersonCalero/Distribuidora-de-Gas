<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Balones')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('balones-index')
@endsection

@canany(['balones.crear', 'balones.editar'])
@section('formulario')
    @livewire('balones-form')
@endsection
@endcanany
