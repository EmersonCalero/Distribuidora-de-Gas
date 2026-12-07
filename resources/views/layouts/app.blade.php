<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Distribuidora de Gas')</title>
    {{-- Letra Inter, como la web de referencia --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite('resources/css/app.css')
</head>
<body class="tema min-h-screen">
    {{-- Livewire necesita UN solo elemento dentro de body: este div envuelve todo --}}
    <div class="flex min-h-screen flex-col">
        {{-- Barra superior fija: marca, usuario y menú --}}
        <header class="sticky top-0 z-40 bg-gas-fondo shadow-[0_2px_5px_rgba(0,0,0,0.1)]">
            <div class="container mx-auto flex items-center justify-between gap-3 px-3 py-2 md:px-6 md:py-3">
                <a href="{{ url('/') }}" class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gas-rojo text-lg text-white md:h-10 md:w-10">🔥</span>
                    <span class="leading-tight">
                        <span class="block text-sm font-extrabold uppercase tracking-tight md:text-base">Distribuidora de Gas</span>
                        <span class="block text-[0.7rem] font-semibold text-gray-600">Quillabamba</span>
                    </span>
                </a>

                @auth
                    <div class="flex items-center gap-2 md:gap-3">
                        <span class="hidden text-right leading-tight sm:block">
                            <span class="block text-sm font-bold">{{ auth()->user()->name }}</span>
                            <span class="block text-xs text-gray-600">{{ ['admin' => 'Administrador', 'almacenero' => 'Almacenero', 'vendedora' => 'Recepcionista', 'repartidor' => 'Repartidor'][auth()->user()->rol] ?? auth()->user()->rol }}</span>
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded bg-gas-negro px-4 py-2 text-xs font-bold uppercase text-white">
                                Salir
                            </button>
                        </form>
                    </div>
                @endauth
            </div>

            @hasSection('menu')
                <div class="container mx-auto px-3 md:px-6">
                    @yield('menu')
                </div>
            @endif
        </header>

        <main class="container mx-auto w-full flex-1 px-3 py-4 md:px-6 md:py-8">
            @auth
                <h1 class="mb-4 text-3xl font-extrabold uppercase tracking-tight md:mb-8 md:text-5xl">@yield('titulo')</h1>
            @endauth

            {{-- En PC: contenido y formulario en columnas. En el celular: uno debajo del otro --}}
            <div class="grid grid-cols-1 gap-4 md:grid-cols-5 md:gap-2">
                @hasSection('formulario')
                    {{-- En el celular el formulario va primero (registrar entrega, cobrar, nuevo pedido) --}}
                    <div class="order-2 min-w-0 md:order-none md:col-span-3">@yield('contenido')</div>
                    <div id="panel-formulario" class="order-1 min-w-0 scroll-mt-32 md:order-none md:col-span-2">@yield('formulario')</div>
                @else
                    <div class="min-w-0 md:col-span-5">@yield('contenido')</div>
                @endif
            </div>
        </main>

        <footer class="border-t border-[#ccc] bg-gas-fondo">
            <div class="container mx-auto flex flex-col gap-1 px-3 py-6 text-xs text-gray-600 md:flex-row md:justify-between md:px-6">
                <span class="font-extrabold uppercase text-gas-negro">Distribuidora de Gas · Quillabamba</span>
                <span>Almacén N°1 Jr. Kiteni · Almacén N°2 Av. 25 de Julio</span>
            </div>
        </footer>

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
