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
        Gate::authorize('gestionar-rutas');

        $this->mensaje = $this->error = '';

        try {
            $rutas->iniciar(RutaEntrega::findOrFail($id));
        } catch (ReglaNegocioException $e) {
            $this->error = $e->getMessage();   // RN-07, RN-10, capacidad...
            return;
        }

        $this->mensaje = 'Ruta iniciada: los pedidos pasaron a En ruta.';
        $this->dispatch('ruta-actualizada');
    }

    public function completar(int $id, RutaService $rutas)
    {
        Gate::authorize('gestionar-rutas');

        $this->mensaje = $this->error = '';

        try {
            $rutas->completar(RutaEntrega::findOrFail($id));
        } catch (ReglaNegocioException $e) {
            $this->error = $e->getMessage();
            return;
        }

        $this->mensaje = 'Ruta completada: el vehículo vuelve a estar disponible.';
        $this->dispatch('ruta-actualizada');
    }

    public function with(): array
    {
        $consulta = RutaEntrega::query()
            ->with(['vehiculo', 'empleado.usuario'])
            ->withSum('pedidos as balones', 'cantidad');

        if ($this->estado) {
            $consulta->where('estado', $this->estado);
        }
        if ($this->zona) {
            $consulta->where('zona', $this->zona);
        }

        return [
            'rutas' => $consulta->latest('id')->paginate(10),
            'zonas' => RutaEntrega::query()->distinct()->orderBy('zona')->pluck('zona'),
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

    <table class="w-full text-left bg-white rounded">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">Ruta</th>
                <th class="p-2">Vehículo y conductor</th>
                <th class="p-2">Carga</th>
                <th class="p-2">Pedidos</th>
                <th class="p-2">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rutas as $r)
                <tr wire:key="ruta-{{ $r->id }}" class="border-b align-top">
                    <td class="p-2">
                        <div class="font-semibold">{{ $r->numero_ruta }}</div>
                        <div class="text-xs">{{ $r->zona }} - {{ str_replace('_', ' ', $r->estado) }}</div>
                        <div class="whitespace-pre-line text-xs text-gray-500">{{ $r->ubicaciones_incluidas }}</div>
                    </td>
                    <td class="p-2 text-sm">
                        {{ $r->vehiculo?->placa ?? 'Sin vehículo' }}<br>
                        <span class="text-xs text-gray-500">
                            {{ $r->empleado ? $r->empleado->usuario->apellido . ', ' . $r->empleado->usuario->nombre : 'Sin conductor' }}
                        </span>
                    </td>
                    <td class="p-2 text-sm whitespace-nowrap">
                        {{ (int) $r->balones }}{{ $r->vehiculo ? ' de ' . $r->vehiculo->capacidad_balones : '' }}
                    </td>
                    <td class="p-2 text-sm">{{ $r->pedidos_completados }} / {{ $r->pedidos_planificados }}</td>
                    <td class="p-2">
                        <div class="flex flex-wrap gap-1">
                            @if ($r->estado === 'planificada')
                                <button type="button" wire:click="$dispatch('editar-ruta', { id: {{ $r->id }} })"
                                        class="rounded bg-blue-600 px-2 py-1 text-xs text-white hover:bg-blue-700">Planificar</button>
                                <button type="button" wire:click="iniciar({{ $r->id }})"
                                        wire:confirm="¿Iniciar esta ruta?"
                                        class="rounded bg-green-600 px-2 py-1 text-xs text-white hover:bg-green-700">Iniciar</button>
                            @elseif ($r->estado === 'en_transito')
                                <button type="button" wire:click="completar({{ $r->id }})"
                                        wire:confirm="¿Marcar la ruta como completada?"
                                        class="rounded bg-indigo-600 px-2 py-1 text-xs text-white hover:bg-indigo-700">Completar</button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-2 text-center">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $rutas->links() }}
</div>
