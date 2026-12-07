<?php

use App\Models\Empleado;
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
    #[On('empleado-guardado')]
    public function refrescar()
    {
    }

    public function with(): array
    {
        $consulta = Empleado::query()->with(['usuario', 'almacen']);

        // El OR va agrupado para no romper otros filtros
        if ($this->buscar) {
            $consulta->where(function ($q) {
                $q->where('cargo', 'like', '%' . $this->buscar . '%')
                  ->orWhereHas('usuario', function ($u) {
                      $u->where('nombre', 'like', '%' . $this->buscar . '%')
                        ->orWhere('apellido', 'like', '%' . $this->buscar . '%')
                        ->orWhere('dni', 'like', '%' . $this->buscar . '%');
                  });
            });
        }

        return [
            'registros' => $consulta->latest('id')->paginate(10),
        ];
    }

    public function eliminar($id)
    {
        Gate::authorize('empleados.eliminar');

        $this->reset(['mensaje', 'error']);

        $registro = Empleado::findOrFail($id);

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($registro) {
                $usuario = $registro->usuario;
                $registro->delete();

                // La persona se borra solo si tampoco es cliente
                if ($usuario && ! $usuario->cliente()->exists()) {
                    $usuario->delete();
                }
            });
        } catch (\Illuminate\Database\QueryException) {
            $this->error = 'No se puede eliminar: tiene registros relacionados (pedidos, compras, rutas u otros).';
            return;
        } catch (\RuntimeException $e) {
            $this->error = $e->getMessage();
            return;
        }

        $this->mensaje = 'Eliminado correctamente.';
        $this->dispatch('empleado-eliminado', id: $id);
    }
};
?>

<div class="space-y-4">
    <input type="text" wire:model.live.debounce.400ms="buscar"
           placeholder="Buscar por nombre, DNI o cargo"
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
                <th class="p-2">Empleado</th>
                <th class="p-2">Cargo</th>
                <th class="p-2">Turno</th>
                <th class="p-2">Horario</th>
                <th class="p-2">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($registros as $r)
                <tr wire:key="empleado-{{ $r->id }}" class="border-b {{ $r->activo ? '' : 'opacity-50' }}">
                    <td class="p-2">{{ $r->usuario->apellido }}, {{ $r->usuario->nombre }}<div class="text-xs text-gray-500">DNI {{ $r->usuario->dni }}</div></td>
                    <td class="p-2">{{ $r->cargo }}<div class="text-xs text-sky-800">{{ $r->almacen?->nombreCorto() ?? 'Ambas sedes' }}</div></td>
                    <td class="p-2"><span class="capitalize">{{ $r->turno === 'manana' ? 'mañana' : $r->turno }}</span></td>
                    <td class="p-2">{{ substr($r->hora_ingreso, 0, 5) }} - {{ substr($r->hora_salida, 0, 5) }}</td>
                    <td class="p-2">
                        @can('empleados.editar')
                        <button type="button"
                                wire:click="$dispatch('editar-empleado', { id: {{ $r->id }} })"
                                class="rounded bg-blue-600 px-3 py-1 text-sm text-white hover:bg-blue-700">
                            Editar
                        </button>
                        @endcan
                        @can('empleados.eliminar')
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
