<?php

use Livewire\Component;

new class extends Component
{
};
?>

@extends('layouts.app')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    @livewire('login-form')
@endsection
