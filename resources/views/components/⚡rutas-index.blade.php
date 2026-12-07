<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\RutaEntrega;
use App\Services\RutaService;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(as: 'estado', except: '')]
    public $estado = '';

    #[Url(as: 'zona', except: '')]
    public $zona = '';

    public $mensaje = '';
    public $error = '';

    // Sugerencia de recorrido que está escribiendo el repartidor
    public $sugiriendo = null;
    public $sugerencia = '';

    public function updating($propiedad)
    {
        if (in_array($propiedad, ['estado', 'zona'])) {
            $this->resetPage();
        }
    }

    #[On('ruta-actualizada')]
    public function refrescar()
    {
    }

    public function iniciar(int $id, RutaService $rutas)
    {
        $ruta = RutaEntrega::findOrFail($id);
        Gate::authorize('operar-ruta', $ruta);

        $this->mensaje = $this->error = '';

        try {
            $rutas->iniciar($ruta);
        } catch (ReglaNegocioException $e) {
            $this->error = $e->getMessage();   // RN-07, RN-10...
            return;
        }

        $this->mensaje = 'Ruta iniciada: los pedidos pasaron a En ruta.';
        $this->dispatch('ruta-actualizada');
    }

    public function completar(int $id, RutaService $rutas)
    {
        $ruta = RutaEntrega::findOrFail($id);
        Gate::authorize('operar-ruta', $ruta);

        $this->mensaje = $this->error = '';

        try {
            $rutas->completar($ruta);
        } catch (ReglaNegocioException $e) {
            $this->error = $e->getMessage();
            return;
        }

        $this->mensaje = 'Ruta completada: la moto vuelve a estar disponible.';
        $this->dispatch('ruta-actualizada');
    }

    public function abrirSugerencia(int $id)
    {
        $ruta = RutaEntrega::findOrFail($id);
        Gate::authorize('sugerir-ruta', $ruta);

        $this->sugiriendo = $ruta->id;
        $this->sugerencia = $ruta->ruta_sugerida ?? '';
        $this->resetValidation();
    }

    public function guardarSugerencia(RutaService $rutas)
    {
        $ruta = RutaEntrega::findOrFail($this->sugiriendo);
        Gate::authorize('sugerir-ruta', $ruta);

        $this->validate(
            ['sugerencia' => ['required', 'string', 'max:1000']],
            [
                'sugerencia.required' => 'Escribe el orden de las paradas o el camino que propones.',
                'sugerencia.max' => 'La sugerencia admite como máximo 1000 caracteres.',
            ]
        );

        $this->mensaje = $this->error = '';

        try {
            $rutas->sugerir($ruta, $this->sugerencia, auth()->id());
        } catch (ReglaNegocioException $e) {
            $this->error = $e->getMessage();
            return;
        }

        $this->reset(['sugiriendo', 'sugerencia']);
        $this->mensaje = 'Sugerencia enviada: la recepcionista la verá en la ruta.';
    }

    public function with(): array
    {
        $user = auth()->user();

        $consulta = RutaEntrega::query()
            ->with(['vehiculo', 'empleado.usuario', 'sugeridaPor', 'almacen', 'pedidos' => fn ($q) => $q->with(['cliente.usuario', 'balon'])->orderBy('id')])
            ->withSum('pedidos as balones', 'cantidad');

        // El repartidor solo ve las rutas donde él es el conductor
        if ($user->rol === 'repartidor') {
            $consulta->where('empleado_id', $user->empleado_id ?? 0);
        }

        if ($this->estado) {
            $consulta->where('estado', $this->estado);
        }
        if ($this->zona) {
            $consulta->where('zona', $this->zona);
        }

        return [
            'rutas' => $consulta->latest('id')->paginate(10),
            'zonas' => RutaEntrega::query()->distinct()->orderBy('zona')->pluck('zona'),
            'sinVinculo' => $user->rol === 'repartidor' && ! $user->empleado_id,
        ];
    }
};
?>

<div class="space-y-4">
    @if ($mensaje)
        <p class="rounded bg-green-100 px-3 py-2 text-green-700">{{ $mensaje }}</p>
    @endif
    @if ($error)
        <p class="rounded bg-red-100 px-3 py-2 text-red-700">{{ $error }}</p>
    @endif
    @if ($sinVinculo)
        <p class="rounded bg-amber-100 px-3 py-2 text-amber-800">Tu cuenta no está vinculada a una ficha de empleado: pide al administrador que la vincule para ver tus rutas.</p>
    @endif

    <div class="grid grid-cols-2 gap-2">
        <select wire:model.live="estado" class="border rounded px-3 py-2 bg-white">
            <option value="">Todos los estados</option>
            <option value="planificada">Planificada</option>
            <option value="en_transito">En tránsito</option>
            <option value="completada">Completada</option>
            <option value="suspendida">Suspendida</option>
        </select>
        <select wire:model.live="zona" class="border rounded px-3 py-2 bg-white">
            <option value="">Todas las zonas</option>
            @foreach ($zonas as $z)
                <option value="{{ $z }}">{{ $z }}</option>
            @endforeach
        </select>
    </div>

    <div class="overflow-x-auto"><table class="w-full text-left bg-white rounded">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">Ruta</th>
                <th class="hidden p-2 xl:table-cell">Moto y repartidor</th>
                <th class="hidden p-2 xl:table-cell">Carga</th>
                <th class="hidden p-2 xl:table-cell">Pedidos</th>
                <th class="p-2">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rutas as $r)
                <tr wire:key="ruta-{{ $r->id }}" class="border-b align-top">
                    <td class="p-2">
                        <div class="font-semibold">{{ $r->numero_ruta }}</div>
                        <div class="text-xs">{{ $r->zona }} - {{ str_replace('_', ' ', $r->estado) }}</div>
                        @if ($r->almacen)
                            <span class="rounded bg-sky-100 px-1 text-xs text-sky-800">Sale de {{ $r->almacen->nombre }}</span>
                        @endif
                        @if ($r->ruta_sugerida)
                            <div class="mt-1 rounded bg-blue-50 px-2 py-1 text-xs">
                                <span class="font-semibold">Recorrido sugerido</span>
                                <span class="text-gray-500">({{ $r->sugeridaPor?->name }}, {{ $r->sugerida_en?->format('d/m H:i') }})</span>
                                <div class="whitespace-pre-line">{{ $r->ruta_sugerida }}</div>
                            </div>
                        @endif
                        {{-- Paradas de la ruta: a quién, dónde y cuánto cobrar --}}
                        <div class="mt-1 text-xs text-gray-600 xl:hidden">
                            {{ $r->vehiculo ? 'Moto ' . $r->vehiculo->placa : 'Sin moto' }}{{ $r->empleado ? ' · ' . $r->empleado->usuario->nombre : '' }}<br>
                            {{ $r->textoCarga() }} · {{ $r->pedidos_completados }} de {{ $r->pedidos_planificados }} entregados
                        </div>
                        <ul class="mt-2 space-y-2 text-sm xl:text-xs">
                            @foreach ($r->pedidos as $p)
                                @php $direccion = $p->direccion_entrega ?: $p->cliente->direccion; @endphp
                                <li wire:key="parada-{{ $p->id }}" class="rounded border p-2 {{ $p->estado === 'entregado' ? 'border-green-200 bg-green-50 text-gray-600' : 'bg-gray-50' }}">
                                    @if ($p->estado === 'entregado')
                                        <span class="mb-1 inline-block rounded bg-green-600 px-2 text-xs font-semibold text-white">✓ Entregado</span>
                                    @endif
                                    <div>
                                        #{{ $p->id }} <strong>{{ $p->cliente->nombreMostrar() }}</strong> · Tel. {{ $p->cliente->usuario->telefono }}<br>
                                        {{ $direccion }} · {{ $p->cantidad }} x {{ $p->balon->descripcion() }}
                                        · @if ($p->saldo() > 0) {{ $p->estado === 'entregado' ? 'debe' : 'cobrar' }} S/ {{ number_format($p->saldo(), 2) }} @else pagado @endif{{ $p->usa_fise ? ' (FISE)' : '' }}
                                    </div>
                                    @if ($p->comentario)
                                        <div class="italic text-gray-600">"{{ $p->comentario }}"</div>
                                    @endif
                                    @if ($p->estado !== 'entregado')
                                        <div class="mt-1 flex flex-wrap gap-2">
                                            <a href="tel:{{ $p->cliente->usuario->telefono }}" class="rounded bg-green-600 px-3 py-2 text-xs font-semibold text-white">Llamar</a>
                                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($direccion . ', Quillabamba') }}" target="_blank"
                                               class="rounded bg-blue-600 px-3 py-2 text-xs font-semibold text-white">Ver en mapa</a>
                                            @if ($p->estado === 'en_ruta' && $r->estado === 'en_transito')
                                                @can('entregas.registrar')
                                                    <a href="{{ route('entregas.index', ['pedido' => $p->id]) }}"
                                                       class="rounded bg-indigo-600 px-3 py-2 text-xs font-semibold text-white">Registrar entrega</a>
                                                @endcan
                                            @endif
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @if ($sugiriendo === $r->id)
                            <div class="mt-2 space-y-1">
                                <textarea rows="4" wire:model="sugerencia" placeholder="Ej.: salir del Almacén N°1 por Jr. Kiteni, bajar por Jr. Espinar hasta la Plaza de Armas y terminar en Av. Miguel Grau..."
                                          class="w-full border rounded px-2 py-1 text-xs"></textarea>
                                @error('sugerencia') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                                <button type="button" wire:click="guardarSugerencia" class="rounded bg-blue-600 px-2 py-1 text-xs text-white">Enviar</button>
                                <button type="button" wire:click="$set('sugiriendo', null)" class="rounded bg-gray-400 px-2 py-1 text-xs text-white">Cancelar</button>
                            </div>
                        @endif
                    </td>
                    <td class="hidden p-2 text-sm xl:table-cell">
                        {{ $r->vehiculo ? $r->vehiculo->nombre() : 'Sin moto' }}<br>
                        <span class="text-xs text-gray-500">
                            {{ $r->empleado ? $r->empleado->usuario->apellido . ', ' . $r->empleado->usuario->nombre : 'Sin repartidor' }}
                        </span>
                    </td>
                    <td class="hidden p-2 text-sm xl:table-cell">
                        @php $c = $r->carga(); @endphp
                        @if ($c['chicos']) <div>{{ $c['chicos'] }} x 10 kg</div> @endif
                        @if ($c['grandes']) <div>{{ $c['grandes'] }} x 45 kg</div> @endif
                        <div class="text-xs text-gray-500">{{ $c['viajes'] }} {{ $c['viajes'] === 1 ? 'viaje' : 'viajes' }} en moto</div>
                    </td>
                    <td class="hidden p-2 text-sm xl:table-cell">{{ $r->pedidos_completados }} / {{ $r->pedidos_planificados }}</td>
                    <td class="p-2">
                        <div class="flex flex-wrap gap-1">
                            @if ($r->estado === 'planificada')
                                @can('rutas.planificar')
                                    <button type="button" wire:click="$dispatch('editar-ruta', { id: {{ $r->id }} })"
                                            class="rounded bg-blue-600 px-2 py-1 text-xs text-white hover:bg-blue-700">Planificar</button>
                                @endcan
                                @can('operar-ruta', $r)
                                    <button type="button" wire:click="iniciar({{ $r->id }})"
                                            wire:confirm="¿Iniciar esta ruta?"
                                            class="rounded bg-green-600 px-2 py-1 text-xs text-white hover:bg-green-700">Iniciar</button>
                                @endcan
                            @elseif ($r->estado === 'en_transito')
                                @can('operar-ruta', $r)
                                    <button type="button" wire:click="completar({{ $r->id }})"
                                            wire:confirm="¿Marcar la ruta como completada?"
                                            class="rounded bg-indigo-600 px-2 py-1 text-xs text-white hover:bg-indigo-700">Completar</button>
                                @endcan
                            @endif
                            @if (in_array($r->estado, ['planificada', 'en_transito']))
                                @can('sugerir-ruta', $r)
                                    <button type="button" wire:click="abrirSugerencia({{ $r->id }})"
                                            class="rounded bg-sky-600 px-2 py-1 text-xs text-white hover:bg-sky-700">Sugerir recorrido</button>
                                @endcan
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-2 text-center">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table></div>

    {{ $rutas->links() }}
</div>
