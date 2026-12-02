<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Distribuidora de Gas')</title>
    @vite('resources/css/app.css')
</head>
<body class="bg-gray-100">
    {{-- Livewire necesita UN solo elemento dentro de body: este div envuelve todo --}}
    <div>
        @auth
            <header class="flex items-center justify-end gap-4 bg-white px-6 py-3 shadow">
                <span class="font-medium">{{ auth()->user()->name }} <span class="text-sm text-gray-500">({{ auth()->user()->rol }})</span></span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded bg-red-600 px-3 py-1 text-white hover:bg-red-700">
                        Salir
                    </button>
                </form>
            </header>
        @endauth

        <div class="container mx-auto grid grid-cols-6 py-10 px-6 mt-7">
            <div class="col-span-1">
                @yield('menu')
            </div>
            @hasSection('formulario')
                <div class="col-span-3">@yield('contenido')</div>
                <div class="col-span-2">@yield('formulario')</div>
            @else
                <div class="col-span-5">@yield('contenido')</div>
            @endif
        </div>
    </div>
</body>
</html>
