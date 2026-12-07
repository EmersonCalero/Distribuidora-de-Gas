<?php

use App\Models\Almacen;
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

    public $mensaje = '';
    public $error = '';

    // Al cambiar la búsqueda, vuelve a la página 1
    public function updating($propiedad)
    {
        if ($propiedad === 'buscar') {
            $this->resetPage();
        }
    }

    // Cuando el formulario guarda, la tabla se vuelve a dibujar
    #[On('almacen-guardado')]
    public function refrescar()
    {
    }

    public function with(): array
    {
        $consulta = Almacen::query();

        // El OR va agrupado para no romper otros filtros
        if ($this->buscar) {
            $consulta->where(function ($q) {
                $q->where('nombre', 'like', '%' . $this->buscar . '%')
                  ->orWhere('direccion', 'like', '%' . $this->buscar . '%');
            });
        }

        return [
            'registros' => $consulta->latest('id')->paginate(10),
        ];
    }

    public function eliminar($id)
    {
        Gate::authorize('almacenes.eliminar');

        $this->reset(['mensaje', 'error']);

        $registro = Almacen::findOrFail($id);

        try {
            $registro->delete();
        } catch (\Illuminate\Database\QueryException) {
            $this->error = 'No se puede eliminar: tiene registros relacionados (pedidos, compras, rutas u otros).';
            return;
        } catch (\RuntimeException $e) {
            $this->error = $e->getMessage();
            return;
        }

        $this->mensaje = 'Eliminado correctamente.';
        $this->dispatch('almacen-eliminado', id: $id);
    }
};
?>

<div class="space-y-4">
    <input type="text" wire:model.live.debounce.400ms="buscar"
           placeholder="Buscar por nombre o dirección"
           class="w-full border rounded px-3 py-2 bg-white">

    @if ($mensaje)
        <p class="rounded bg-green-100 px-3 py-2 text-green-700">{{ $mensaje }}</p>
    @endif
    @if ($error)
        <p class="rounded bg-red-100 px-3 py-2 text-red-700">{{ $error }}</p>
    @endif

    <div class="overflow-x-auto"><table class="w-full text-left bg-white rounded">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-2">Nombre</th>
                <th class="p-2">Dirección</th>
                <th class="p-2">Capacidad</th>
                <th class="p-2">Zonas que atiende</th>
                <th class="p-2">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($registros as $r)
                <tr wire:key="almacen-{{ $r->id }}" class="border-b">
                    <td class="p-2">{{ $r->nombre }}</td>
                    <td class="p-2">{{ $r->direccion }}</td>
                    <td class="p-2">{{ number_format($r->capacidad) }} balones</td>
                    <td class="p-2 text-sm">{{ $r->zonas ?: '-' }}</td>
                    <td class="p-2">
                        @can('almacenes.editar')
                        <button type="button"
                                wire:click="$dispatch('editar-almacen', { id: {{ $r->id }} })"
                                class="rounded bg-blue-600 px-3 py-1 text-sm text-white hover:bg-blue-700">
                            Editar
                        </button>
                        @endcan
                        @can('almacenes.eliminar')
                        <button type="button"
                                wire:click="eliminar({{ $r->id }})"
                                wire:confirm="¿Eliminar este registro? Esta acción no se puede deshacer."
                                class="rounded bg-red-600 px-3 py-1 text-sm text-white hover:bg-red-700">
                            Eliminar
                        </button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-2 text-center">Sin datos.</td>
                </tr>
            @endforelse
        </tbody>
    </table></div>

    {{ $registros->links() }}
</div>
