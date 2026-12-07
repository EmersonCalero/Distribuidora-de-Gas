<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Pedido;
use App\Services\PedidoService;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public $buscar = '';

    #[Url(as: 'estado', except: '')]
    public $estado = '';

    #[Url(as: 'frecuente', except: '')]
    public $frecuente = '';

    #[Url(as: 'sede', except: '')]
    public $sede = '';

    public function updating($propiedad)
    {
        if (in_array($propiedad, ['buscar', 'estado', 'frecuente', 'sede'])) {
            $this->resetPage();
        }
    }

    public $aviso = '';

    #[On('pedido-guardado')]
    public function refrescar()
    {
    }

    // Mensaje que envían otros componentes (por ejemplo, al confirmar un pedido)
    #[On('pedido-aviso')]
    public function mostrarAviso($mensaje)
    {
        $this->aviso = $mensaje;
    }

    public function cancelar(int $id, PedidoService $pedidos)
    {
        Gate::authorize('pedidos.cancelar');

        try {
            $pedidos->cancelar(Pedido::findOrFail($id));
        } catch (ReglaNegocioException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        session()->flash('ok', 'Pedido cancelado.');
    }

    public function with(): array
    {
        $consulta = Pedido::query()->with(['cliente.usuario', 'balon', 'rutaEntrega', 'almacen', 'empleado.usuario', 'registradoPor']);

        if ($this->buscar) {
            $consulta->whereHas('cliente', function ($c) {
                $c->where('nombre_comercial', 'like', '%' . $this->buscar . '%')
                  ->orWhereHas('usuario', function ($u) {
                $u->where('nombre', 'like', '%' . $this->buscar . '%')
                  ->orWhere('apellido', 'like', '%' . $this->buscar . '%')
                  ->orWhere('dni', 'like', '%' . $this->buscar . '%')
                  ->orWhere('telefono', 'like', '%' . $this->buscar . '%');
            });
            });
        }

        if ($this->estado) {
            $consulta->where('estado', $this->estado);
        }

        if ($this->sede) {
            $consulta->where('almacen_id', $this->sede);
        }

        if ($this->frecuente !== '') {
            $consulta->whereHas('cliente', fn ($c) => $c->where('es_frecuente', (bool) $this->frecuente));
        }

        return ['pedidos' => $consulta->latest('id')->paginate(10), 'sedes' => \App\Models\Almacen::orderBy('id')->get()];
    }
};
?>

<div class="space-y-4">
    @if ($aviso)
        <p class="rounded bg-green-100 px-3 py-2 text-green-700">{{ $aviso }}</p>
    @endif
    @if (session('ok'))
        <p class="rounded bg-green-100 px-3 py-2 text-green-700">{{ session('ok') }}</p>
    @endif
    @if (session('error'))
        <p class="rounded bg-red-100 px-3 py-2 text-red-700">{{ session('error') }}</p>
    @endif

    <div class="grid grid-cols-3 gap-2">
        <input type="text" wire:model.live.debounce.400ms="buscar"
               placeholder="Buscar por negocio, nombre, DNI o teléfono"
               class="col-span-3 border rounded px-3 py-2 bg-white">

        <select wire:model.live="estado" class="col-span-2 border rounded px-3 py-2 bg-white">
            <option value="">Todos los estados</option>
            <option value="pendiente">Pendiente</option>
            <option value="confirmado">Confirmado</option>
            <option value="en_ruta">En ruta</option>
            <option value="entregado">Entregado</option>
            <option value="cancelado">Cancelado</option>
        </select>

        <select wire:model.live="sede" class="col-span-2 border rounded px-3 py-2 bg-white">
            <option value="">Todas las sedes</option>
            @foreach ($sedes as $s)
                <option value="{{ $s->id }}">{{ $s->nombre }}</option>
            @endforeach
        </select>

        <select wire:model.live="frecuente" class="border rounded px-3 py-2 bg-white">
            <option value="">Todos</option>
            <option value="1">Frecuentes</option>
            <option value="0">No frecuentes</option>
        </select>
    </div>

    @php
        $colores = [
            'pendiente' => 'bg-yellow-100 text-yellow-800',
            'confirmado' => 'bg-blue-100 text-blue-800',
            'en_ruta' => 'bg-indigo-100 text-indigo-800',
            'entregado' => 'bg-green-100 text-green-800',
            'cancelado' => 'bg-red-100 text-red-800',
        ];
        $pagos = [
            'pendiente' => 'bg-red-100 text-red-800',
            'parcial' => 'bg-orange-100 text-orange-800',
            'pagado' => 'bg-green-100 text-green-800',
        ];
    @endphp

    <div class="overflow-x-auto"><table class="w-full text-left bg-white rounded">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">N°</th>
                <th class="p-2">Cliente</th>
                <th class="p-2">Pedido</th>
                <th class="p-2">Total</th>
                <th class="p-2">Estado</th>
                <th class="p-2">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pedidos as $p)
                <tr wire:key="pedido-{{ $p->id }}" class="border-b">
                    <td class="p-2">{{ $p->id }}</td>
                    <td class="p-2">
                        <span class="font-medium">{{ $p->cliente->nombreMostrar() }}</span>
                        @if ($p->cliente->nombre_comercial)
                            <div class="text-xs text-gray-500">Encargado: {{ $p->cliente->contacto() }}</div>
                        @endif
                        @if ($p->cliente->es_frecuente)
                            <span class="ml-1 rounded bg-yellow-200 px-2 text-xs">Frecuente</span>
                        @endif
                        <div class="text-xs text-gray-500">{{ $p->cliente->zona }}</div>
                        @if ($p->almacen)
                            <span class="rounded bg-sky-100 px-1 text-xs text-sky-800">{{ $p->almacen->nombreCorto() }}</span>
                        @endif
                        <div class="text-xs text-gray-500">Tomó: {{ $p->tomadoPor() }}</div>
                    </td>
                    <td class="p-2">
                        {{ $p->cantidad }} x {{ $p->balon->descripcion() }}
                        <div class="text-xs text-gray-500">S/ {{ number_format($p->precio_unitario, 2) }} c/u</div>
                        <div class="text-xs text-gray-500">{{ $p->direccion_entrega }}</div>
                        @if ($p->comentario)
                            <div class="text-xs italic text-gray-600">"{{ $p->comentario }}"</div>
                        @endif
                    </td>
                    <td class="p-2 whitespace-nowrap">
                        S/ {{ number_format($p->total, 2) }}
                        <div class="text-xs text-gray-500">{{ ucfirst($p->tipo_comprobante) }} {{ $p->numero_comprobante }}</div>
                        @if ($p->usa_fise)
                            <span class="rounded bg-green-100 px-1 text-xs text-green-800">FISE</span>
                        @endif
                        @if ($p->estado !== 'cancelado')
                            <span class="rounded px-1 text-xs {{ $pagos[$p->estado_pago] }}">{{ $p->estado_pago }}</span>
                        @endif
                    </td>
                    <td class="p-2">
                        <span class="rounded px-2 py-1 text-xs {{ $colores[$p->estado] }}">{{ str_replace('_', ' ', $p->estado) }}</span>
                        @if ($p->rutaEntrega)
                            <div class="text-xs text-gray-500">{{ $p->rutaEntrega->numero_ruta }}</div>
                        @endif
                    </td>
                    <td class="p-2">
                        @if ($p->estado !== 'cancelado')
                            <a href="{{ route('comprobantes.show', $p) }}" target="_blank"
                               class="mb-1 inline-block rounded bg-gray-600 px-2 py-1 text-xs text-white hover:bg-gray-700">{{ ucfirst($p->tipo_comprobante) }}</a>
                        @endif
                        @if ($p->estado === 'pendiente')
                            <div class="flex flex-wrap gap-1">
                                @can('pedidos.editar')
                                <button type="button" wire:click="$dispatch('editar-pedido', { id: {{ $p->id }} })"
                                        class="rounded bg-blue-600 px-2 py-1 text-xs text-white hover:bg-blue-700">Editar</button>
                                @endcan
                                @can('pedidos.confirmar')
                                <button type="button" wire:click="$dispatch('confirmar-pedido', { id: {{ $p->id }} })"
                                        class="rounded bg-green-600 px-2 py-1 text-xs text-white hover:bg-green-700">Confirmar</button>
                                @endcan
                                @can('pedidos.cancelar')
                                <button type="button" wire:click="cancelar({{ $p->id }})"
                                        wire:confirm="¿Cancelar este pedido?"
                                        class="rounded bg-red-600 px-2 py-1 text-xs text-white hover:bg-red-700">Cancelar</button>
                                @endcan
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-2 text-center">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table></div>

    {{ $pedidos->links() }}
</div>
