<?php

use App\Exceptions\ReglaNegocioException;
use App\Models\Pedido;
use App\Services\RutaService;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public $mensaje = '';
    public $error = '';

    #[On('ruta-actualizada')]
    public function refrescar()
    {
    }

    public function asignar(int $id, RutaService $rutas)
    {
        Gate::authorize('rutas.asignar');

        $this->mensaje = $this->error = '';

        try {
            $pedido = $rutas->asignar(Pedido::findOrFail($id));
        } catch (ReglaNegocioException $e) {
            $this->error = $e->getMessage();
            return;
        }

        $ruta = $pedido->rutaEntrega;
        $this->mensaje = 'Pedido #' . $pedido->id
            . ((int) $ruta->pedidos_planificados === 1 ? ' asignado a una ruta nueva: ' : ' agregado a la ruta existente: ')
            . $ruta->numero_ruta . ' (zona ' . $ruta->zona . ').';

        $this->dispatch('ruta-actualizada');
    }

    public function asignarTodos(RutaService $rutas)
    {
        Gate::authorize('rutas.asignar');

        $this->mensaje = $this->error = '';
        $hechos = 0;

        foreach ($rutas->pedidosPorAsignar() as $pedido) {
            try {
                $rutas->asignar($pedido);
                $hechos++;
            } catch (ReglaNegocioException $e) {
                $this->error = 'Pedido #' . $pedido->id . ': ' . $e->getMessage();
                break;
            }
        }

        $this->mensaje = $hechos . ' pedido(s) asignado(s) a rutas.';
        $this->dispatch('ruta-actualizada');
    }

    public function with(): array
    {
        return ['pendientes' => app(RutaService::class)->pedidosPorAsignar()];
    }
};
?>

<div class="space-y-3 rounded-xl bg-white p-4 shadow">
    <div class="flex items-center justify-between">
        <h2 class="text-lg font-bold">Pedidos por asignar ({{ $pendientes->count() }})</h2>
        @if ($pendientes->isNotEmpty())
            @can('rutas.asignar')
            <button type="button" wire:click="asignarTodos"
                    class="rounded bg-green-600 px-3 py-1 text-sm text-white hover:bg-green-700">Asignar todos</button>
            @endcan
        @endif
    </div>

    @if ($mensaje)
        <p class="rounded bg-green-100 px-3 py-2 text-sm text-green-700">{{ $mensaje }}</p>
    @endif
    @if ($error)
        <p class="rounded bg-red-100 px-3 py-2 text-sm text-red-700">{{ $error }}</p>
    @endif

    @if ($pendientes->isEmpty())
        <p class="text-sm text-gray-500">No hay pedidos confirmados sin ruta.</p>
    @else
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead>
                <tr class="bg-gray-200">
                    <th class="p-2">N°</th>
                    <th class="p-2">Cliente</th>
                    <th class="p-2">Zona y sede</th>
                    <th class="p-2">Balones</th>
                    <th class="p-2"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pendientes as $p)
                    <tr wire:key="por-asignar-{{ $p->id }}" class="border-b">
                        <td class="p-2">{{ $p->id }}</td>
                        <td class="p-2">
                            <span class="font-medium">{{ $p->cliente->nombreMostrar() }}</span>
                            @if ($p->cliente->es_frecuente)
                                <span class="ml-1 rounded bg-yellow-200 px-2 text-xs">Frecuente</span>
                            @endif
                            <div class="text-xs text-gray-500">{{ $p->direccion_entrega ?: $p->cliente->direccion }}</div>
                        </td>
                        <td class="p-2">{{ $p->cliente->zona }}<div class="text-xs text-sky-800">{{ $p->almacen?->nombreCorto() ?? 'Sin sede' }}</div></td>
                        <td class="p-2">{{ $p->cantidad }}</td>
                        <td class="p-2">
                            @can('rutas.asignar')
                            <button type="button" wire:click="asignar({{ $p->id }})"
                                    class="rounded bg-blue-600 px-2 py-1 text-xs text-white hover:bg-blue-700">Asignar a ruta</button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @endif
</div>
