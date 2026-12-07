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
            <header class="flex flex-wrap items-center justify-between gap-2 bg-white px-3 py-2 shadow md:justify-end md:gap-4 md:px-6 md:py-3">
                <span class="text-sm font-medium md:text-base">{{ auth()->user()->name }} <span class="text-sm text-gray-500">({{ ['admin' => 'Administrador', 'almacenero' => 'Almacenero', 'vendedora' => 'Recepcionista', 'repartidor' => 'Repartidor'][auth()->user()->rol] ?? auth()->user()->rol }})</span></span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded bg-red-600 px-3 py-1 text-white hover:bg-red-700">
                        Salir
                    </button>
                </form>
            </header>
        @endauth

        {{-- En PC: menú, contenido y formulario en columnas. En el celular: uno debajo del otro --}}
        <div class="container mx-auto grid grid-cols-1 gap-4 px-3 py-3 md:mt-7 md:grid-cols-6 md:gap-0 md:px-6 md:py-10">
            <div class="order-1 md:order-none md:col-span-1">
                @yield('menu')
            </div>
            @hasSection('formulario')
                {{-- En el celular el formulario va primero (registrar entrega, cobrar, nuevo pedido) --}}
                <div class="order-3 min-w-0 md:order-none md:col-span-3">@yield('contenido')</div>
                <div id="panel-formulario" class="order-2 min-w-0 scroll-mt-2 md:order-none md:col-span-2">@yield('formulario')</div>
            @else
                <div class="order-2 min-w-0 md:order-none md:col-span-5">@yield('contenido')</div>
            @endif
        </div>

        {{-- Ventana para confirmar (eliminar, cancelar...): siempre al centro de la pantalla --}}
        <div id="confirmacion" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl">
                <p id="confirmacion-texto" class="text-base font-medium"></p>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" id="confirmacion-no" class="rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">No</button>
                    <button type="button" id="confirmacion-si" class="rounded bg-red-600 px-4 py-2 text-white hover:bg-red-700">Sí, continuar</button>
                </div>
            </div>
        </div>

        <script>
            (() => {
                // 1) Al pulsar Editar, Historial, + Casa/Negocio, Confirmar, Cobrar, Planificar...:
                //    la pantalla baja o sube hasta el panel que se abrió.
                let abrirPanel = false;
                document.addEventListener('click', (e) => {
                    const boton = e.target.closest('[wire\\:click]');
                    if (boton && (boton.getAttribute('wire:click') || '').includes('$dispatch(')) {
                        abrirPanel = true;
                        setTimeout(() => { abrirPanel = false; }, 2000);   // si no se abrió ningún panel, se olvida
                    }
                }, true);

                document.addEventListener('livewire:init', () => {
                    Livewire.hook('commit', ({ component, succeed }) => {
                        succeed(() => {
                            if (! abrirPanel) return;
                            setTimeout(() => {
                                const panel = component.el;
                                // Solo los paneles de la derecha (en el celular, el de arriba)
                                if (panel && panel.closest('#panel-formulario') && panel.offsetHeight > 0) {
                                    abrirPanel = false;
                                    panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                }
                            }, 60);
                        });
                    });
                });

                // 2) wire:confirm muestra esta ventana centrada en lugar del aviso del navegador
                const ventana = document.getElementById('confirmacion');
                const texto = document.getElementById('confirmacion-texto');
                const confirmarOriginal = window.confirm.bind(window);
                let aceptado = false;
                let pendiente = null;

                window.confirm = (mensaje) => aceptado ? true : confirmarOriginal(mensaje);

                const cerrar = () => { ventana.classList.add('hidden'); ventana.classList.remove('flex'); pendiente = null; };

                document.addEventListener('click', (e) => {
                    const el = e.target.closest('[wire\\:confirm]');
                    if (! el || aceptado) return;
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    pendiente = el;
                    texto.textContent = el.getAttribute('wire:confirm') || '¿Seguro?';
                    ventana.classList.remove('hidden');
                    ventana.classList.add('flex');
                    document.getElementById('confirmacion-si').focus();
                }, true);

                document.getElementById('confirmacion-no').addEventListener('click', cerrar);
                ventana.addEventListener('click', (e) => { if (e.target === ventana) cerrar(); });
                document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && pendiente) cerrar(); });
                document.getElementById('confirmacion-si').addEventListener('click', () => {
                    const el = pendiente;
                    cerrar();
                    if (! el) return;
                    aceptado = true;
                    el.click();          // Livewire ejecuta la acción; su confirm() recibe "sí"
                    aceptado = false;
                });
            })();
        </script>
    </div>
</body>
</html>
