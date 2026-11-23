<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Stock')

@section('menu')
    @include('layouts.menu')
@endsection

@section('contenido')
    @livewire('stock-index')
@endsection

@section('formulario')
    @livewire('stock-form')
@endsection
