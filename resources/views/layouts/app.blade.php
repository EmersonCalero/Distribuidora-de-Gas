<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Distribuidora de Gas')</title>
    @vite('resources/css/app.css')
</head>
<body class="bg-gray-100">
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
</body>
</html>