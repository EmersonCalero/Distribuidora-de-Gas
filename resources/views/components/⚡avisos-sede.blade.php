<?php

use App\Models\Empleado;
use App\Models\Pedido;
use Livewire\Component;

/*
 * Aviso para el repartidor: pedidos nuevos de las zonas de su sede, los registre quien los registre
 * (cualquiera de las recepcionistas o el dueño). Se actualiza solo cada 15 segundos y, si el repartidor
 * activó los avisos, suena y vibra el celular cuando llega uno nuevo.
 */
new class extends Component
{
    public ?int $ultimo = null;   // último pedido visto, para saber si llegó uno nuevo

    public function with(): array
    {
        $empleado = auth()->user()->empleado_id ? Empleado::with('almacen')->find(auth()->user()->empleado_id) : null;
        $sede = $empleado?->almacen;

        $pedidos = $sede
            ? Pedido::with(['cliente.usuario', 'balon', 'empleado', 'registradoPor', 'rutaEntrega'])
                ->where('almacen_id', $sede->id)
                ->whereIn('estado', ['pendiente', 'confirmado'])
                ->orderByDesc('created_at')
                ->get()
            : collect();

        // Si llegó un pedido nuevo desde la última revisión, el navegador suena y vibra
        $max = (int) $pedidos->max('id');
        if ($this->ultimo !== null && $max > $this->ultimo) {
            $this->dispatch('nuevo-pedido');
        }
        $this->ultimo = $max;
        $this->dispatch('avisos-actualizados', total: $pedidos->count());

        return ['sede' => $sede, 'pedidos' => $pedidos];
    }
};
?>

<div wire:poll.15s class="mb-4 rounded-xl border-2 border-amber-400 bg-amber-50 p-3 md:p-4"
     x-data="{
        activo: (() => { try { return localStorage.getItem('avisosGas') === '1'; } catch (e) { return false; } })(),
        activar() {
            this.activo = true;
            try { localStorage.setItem('avisosGas', '1'); } catch (e) {}
            this.sonar();
        },
        sonar() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                [0, 0.35].forEach(t => {
                    const o = ctx.createOscillator(); const g = ctx.createGain();
                    o.frequency.value = 880; o.connect(g); g.connect(ctx.destination);
                    g.gain.setValueAtTime(0.3, ctx.currentTime + t);
                    o.start(ctx.currentTime + t); o.stop(ctx.currentTime + t + 0.25);
                });
            } catch (e) {}
            if (navigator.vibrate) navigator.vibrate([300, 150, 300]);
        }
     }"
     x-on:nuevo-pedido.window="if (activo) sonar()"
     x-on:avisos-actualizados.window="document.title = ($event.detail.total ? '(' + $event.detail.total + ') ' : '') + 'Rutas'">
    @if (! $sede)
        <p class="text-sm text-amber-800">Tu cuenta no tiene sede asignada: pide al administrador que la vincule.</p>
    @else
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-bold">
                Pedidos nuevos de tu sede
                <span class="rounded-full bg-amber-500 px-2 text-sm text-white">{{ $pedidos->count() }}</span>
            </h2>
            <button type="button" x-show="! activo" x-on:click="activar()"
                    class="rounded bg-amber-600 px-3 py-2 text-sm font-semibold text-white">Activar sonido y vibración</button>
            <span x-show="activo" class="text-xs text-green-700">Avisos con sonido activados</span>
        </div>
        <p class="text-xs text-gray-600">{{ $sede->nombre }} · zonas {{ $sede->zonas }}. Se actualiza solo.</p>

        @forelse ($pedidos as $p)
            @php $direccion = $p->direccion_entrega ?: $p->cliente->direccion; @endphp
            <div wire:key="aviso-{{ $p->id }}" class="mt-2 rounded bg-white px-3 py-2 text-sm shadow-sm">
                @if ($p->created_at->gt(now()->subMinutes(30)))
                    <span class="rounded bg-red-600 px-1 text-xs font-semibold text-white">NUEVO</span>
                @endif
                <strong>#{{ $p->id }} {{ $p->cliente->nombreMostrar() }}</strong>
                <div>{{ $p->cantidad }} x {{ $p->balon->descripcion() }}</div>
                <div class="text-gray-700">{{ $direccion }} · {{ $p->cliente->zona }}</div>
                <div class="text-xs text-gray-500">
                    Lo tomó {{ $p->tomadoPor() }} a las {{ $p->created_at->format('H:i') }} ·
                    {{ $p->estado === 'pendiente' ? 'por confirmar' : ($p->rutaEntrega ? 'en tu ruta ' . $p->rutaEntrega->numero_ruta : 'confirmado, falta asignar a una ruta') }}
                </div>
                <div class="mt-2 flex flex-wrap gap-2">
                    <a href="tel:{{ $p->cliente->usuario->telefono }}" class="rounded bg-green-600 px-3 py-2 text-xs font-semibold text-white">Llamar</a>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($direccion . ', Quillabamba') }}" target="_blank"
                       class="rounded bg-blue-600 px-3 py-2 text-xs font-semibold text-white">Ver en mapa</a>
                </div>
            </div>
        @empty
            <p class="mt-2 text-sm text-gray-600">No hay pedidos nuevos por ahora.</p>
        @endforelse
    @endif
</div>
